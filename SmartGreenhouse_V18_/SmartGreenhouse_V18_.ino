// ============================================================================
// Project C.O.R.A. — Final Integrated Controller (ESP32-S3) — v18.2 Dual-Mode + AI
// - Password-Protected WiFiManager Portal ("Project-CORA-Setup") + NVS Storage
//   * Fillable Portal Fields: Mode, Local/Cloud Hosts, Reverb Keys, Device ID,
//     Device API Key, AI Endpoint Path, Pump Cap (ms), Tank Cutoff (cm), Banner
// - Built-In ESP32-S3 RGB Status LED (GPIO 48 / RGB_BUILTIN):
//     * Blinking Purple -> WiFi Setup Portal Open
//     * Solid Red       -> E-Stop Latched (ERR 000)
//     * Solid Amber     -> Sensor/Threshold Warning (ERR 001-007) or Offline
//     * Solid Cyan      -> ONLINE Mode (Laravel Cloud Active)
//     * Solid Green     -> LOCAL Mode (LAN Active)
// - Dedicated FreeRTOS Button Task (5ms scan + 25ms stable-state filter on Core 0)
// - 5-Page 20x4 I2C LCD UI (Pages 1-4 Hardware + Page 5 C.O.R.A. AI Summary)
// ============================================================================

#include <Arduino.h>
#include <Wire.h>
#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <WebSocketsClient.h>
#include <ArduinoJson.h>
#include <WiFiManager.h>
#include <Preferences.h>
#include <DHT.h>
#include <BH1750.h>
#include <RTClib.h>
#include <ESP32Servo.h>
#include "driver/gpio.h"

struct DebouncedBtn;

// ============================================================================
// 1A. PIN DEFINITIONS (Verified #1 - #10)
// ============================================================================
constexpr uint8_t PIN_SOIL_ADC      = 1;   // #4 Capacitive Soil Moisture V1.2 (0-3.0V)
constexpr uint8_t PIN_MQ135_ADC     = 2;   // #1 MQ-135 Air Quality (5V -> 20k/10k divider)

constexpr uint8_t PIN_DHT           = 4;   // #3 DHT22 Temp & Humidity (3.3V)
constexpr uint8_t PIN_US_TRIG       = 10;  // #5 HC-SR04 Trig (Direct 3.3V)
constexpr uint8_t PIN_US_ECHO       = 11;  // #5 HC-SR04 Echo (5V -> 1k/2k divider)

constexpr uint8_t PIN_I2C_SDA       = 8;   // Primary Sensor Bus: BH1750 (0x23), DS3231 (0x68)
constexpr uint8_t PIN_I2C_SCL       = 9;
constexpr uint8_t PIN_LCD_SDA       = 6;   // Optional Dedicated LCD Bus (Wire1)
constexpr uint8_t PIN_LCD_SCL       = 7;

// #8 4-Channel Active-LOW Relay Module (OFF = HIGH, ON = LOW)
constexpr uint8_t RELAY_PINS[4]     = {12, 13, 14, 15}; // R1:Pump, R2:Fans, R3:Lights, R4:Humid
const char* RELAY_NAMES[4]          = {"R1:Pump", "R2:Fans", "R3:Lights", "R4:Humid"};
constexpr uint8_t RELAY_OFF         = HIGH;
constexpr uint8_t RELAY_ON          = LOW;

// #7 360-Degree Continuous Shade Mesh Servo (External 5V Rail)
constexpr uint8_t PIN_MESH_SERVO    = 47;

// #10 Manual Override Push Buttons (Active-LOW to GND with INPUT_PULLUP)
constexpr uint8_t BTN_PINS[4]       = {17, 21, 39, 38}; // 17->R1, 21->R2(Fans), 39->R3, 38->R4
constexpr uint8_t BTN_MESH          = 18;               // 18->Shade Mesh Servo only
constexpr uint8_t BTN_ESTOP         = 40;               // Hardware E-Stop on GPIO 40 (NO Tactile Button)
constexpr uint8_t BTN_MODE          = 42;               // Short: Next Page | 1.2s: Mode | 2.0s: E-Stop Reset
constexpr uint8_t BTN_WIFI_RESET    = 0;                // Onboard BOOT Button (Hold 3.0s -> Reset Wi-Fi Portal)

constexpr uint8_t ESTOP_TRIGGER_LEVEL = LOW;

// Onboard ESP32-S3 Addressable RGB LED (GPIO 48 / RGB_BUILTIN)
#ifndef RGB_BUILTIN
  #define RGB_BUILTIN 48
#endif
constexpr uint8_t RGB_LEVEL         = 35;

// ============================================================================
// 1B. PORTAL-CONFIGURABLE SETTINGS (PERSISTENT NVS)
// ============================================================================
Preferences prefs;

const char* AP_PORTAL_SSID          = "Project-CORA-Setup";
const char* AP_PORTAL_PASS          = "cora2026setup";

// Fillable in Captive Portal (192.168.4.1) & persisted in NVS
bool useCloudMode                   = false;
char localServerHost[48]            = "192.168.8.101";
constexpr uint16_t LOCAL_HTTP_PORT  = 8000;
constexpr uint16_t LOCAL_REVERB_PORT= 8080;
char localReverbKey[48]             = "cora-local-key";

char cloudAppHost[80]               = "greenhouse-web.laravel.cloud";
char cloudReverbHost[80]            = "ws-greenhouse-web.laravel.cloud";
constexpr uint16_t CLOUD_REVERB_PORT= 443;
char cloudReverbKey[48]             = "replace_with_cloud_reverb_key";

char deviceId[32]                   = "esp32-01";
char deviceApiKey[64]               = "cora_esp32_01_secret_key_2026_abcdef";
char aiSummaryPath[64]              = "/api/esp32/tft-summary";
char lcdFooterBanner[21]            = "BSIT NT 3101";

unsigned long maxPumpRuntimeMs      = 8000UL;
float tankLowWarnCm                 = 15.0f;

String apiTelemetryUrl;
String apiV1PollUrl;
String apiV1AckUrl;
String apiAiSummaryUrl;
String reverbChannelName;

constexpr unsigned long TELEMETRY_INTERVAL_MS = 2000UL;
constexpr unsigned long COMMAND_POLL_MS       = 750UL;
constexpr unsigned long AI_SUMMARY_POLL_MS    = 15000UL; // Poll AI summary every 15s (zero extra Gemini quota)

WebSocketsClient webSocket;
WiFiClient plainClient;
WiFiClientSecure secureClient;

// ============================================================================
// 1C. C.O.R.A. AI LIVE STATE (DISPLAYED ON LCD PAGE 5/5)
// ============================================================================
struct CoraAiState {
  bool synced         = false;
  int envScore        = -1;
  char status[16]     = "WAITING";
  char line1[21]      = "No AI sync yet";
  char line2[21]      = "Enable web push";
} coraAi;

// ============================================================================
// 1D. ONBOARD RGB LED & ENDPOINT BUILDER
// ============================================================================
void setRgbColor(uint8_t r, uint8_t g, uint8_t b) {
  neopixelWrite(RGB_BUILTIN, r, g, b);
}

void rebuildEndpointsAndSocket() {
  String base;
  const char* activeReverbHost;
  uint16_t activeReverbPort;
  const char* activeReverbKey;

  if (useCloudMode) {
    base             = String("https://") + cloudAppHost;
    activeReverbHost = cloudReverbHost;
    activeReverbPort = CLOUD_REVERB_PORT;
    activeReverbKey  = cloudReverbKey;
  } else {
    base             = String("http://") + localServerHost + ":" + String(LOCAL_HTTP_PORT);
    activeReverbHost = localServerHost;
    activeReverbPort = LOCAL_REVERB_PORT;
    activeReverbKey  = localReverbKey;
  }

  String pathPrefix = (aiSummaryPath[0] == '/') ? String(aiSummaryPath) : (String("/") + aiSummaryPath);

  apiTelemetryUrl   = base + "/api/devices/telemetry";
  apiV1PollUrl      = base + "/api/v1/device/poll";
  apiV1AckUrl       = base + "/api/v1/device/ack";
  apiAiSummaryUrl   = base + pathPrefix;
  reverbChannelName = String("greenhouse.") + deviceId;

  Serial.printf("[NET ] Mode: %s | API Base: %s | AI: %s\n",
                useCloudMode ? "ONLINE (LARAVEL CLOUD TLS)" : "LOCAL (LAN)",
                base.c_str(), apiAiSummaryUrl.c_str());

  webSocket.disconnect();
  String wsPath = String("/app/") + activeReverbKey + "?protocol=7&client=esp32-cora&version=1.0";
  if (useCloudMode) {
    webSocket.beginSSL(activeReverbHost, activeReverbPort, wsPath.c_str());
  } else {
    webSocket.begin(activeReverbHost, activeReverbPort, wsPath.c_str());
  }
  webSocket.setReconnectInterval(3000);
}

bool beginDualHttp(HTTPClient& http, const String& url, uint16_t timeoutMs) {
  http.setTimeout(timeoutMs);
  if (useCloudMode) {
    secureClient.setInsecure();
    return http.begin(secureClient, url);
  } else {
    return http.begin(plainClient, url);
  }
}

// ============================================================================
// 2. CALIBRATED THRESHOLDS & SAFETY CONSTANTS (#1 - #10)
// ============================================================================
constexpr bool FORCE_RTC_COMPILE_SYNC = false;

constexpr int SOIL_RAW_DRY            = 60;
constexpr int SOIL_RAW_WET            = 1700;
constexpr float SOIL_DRY_TRIGGER_PCT  = 35.0f;
constexpr float SOIL_WET_STOP_PCT     = 55.0f;

constexpr float MQ135_FAN_ON_V        = 0.60f;
constexpr float MQ135_FAN_OFF_V       = 0.35f;
constexpr unsigned long MQ135_WARMUP_LOCKOUT_MS = 120000UL;

constexpr float TEMP_FAN_ON_C         = 40.0f;
constexpr float TEMP_FAN_OFF_C        = 34.0f;
constexpr float HUMID_LOW_ON_PCT      = 55.0f;
constexpr float HUMID_HIGH_OFF_PCT    = 68.0f;
constexpr float HUMID_EXHAUST_ON_PCT  = 82.0f;
constexpr float LUX_LIGHTS_ON         = 350.0f;
constexpr float LUX_LIGHTS_OFF        = 650.0f;

constexpr uint8_t DAY_START_HOUR      = 6;
constexpr uint8_t DAY_END_HOUR        = 20;

constexpr int SERVO_STOP_US                  = 1500;
constexpr int SERVO_CLOSE_US                 = 1800;
constexpr int SERVO_OPEN_US                  = 1200;
constexpr unsigned long MESH_CLOSE_TRAVEL_MS = 12500UL;
constexpr unsigned long MESH_OPEN_TRAVEL_MS  = 11500UL;

constexpr unsigned long PUMP_COOLDOWN_MS      = 1800000UL;
constexpr unsigned long MAX_HUMID_RUNTIME_MS  = 180000UL;
constexpr unsigned long ESTOP_DEBOUNCE_MS     = 30UL;
constexpr unsigned long DHT_MIN_INTERVAL_MS   = 2000UL;
constexpr unsigned long DEBOUNCE_STABLE_MS    = 25UL;
constexpr unsigned long BTN42_SHORT_MAX_MS    = 800UL;
constexpr unsigned long BTN42_LONG_MODE_MS    = 1200UL;
constexpr unsigned long BTN42_ESTOP_RESET_MS  = 2000UL;
constexpr unsigned long WIFI_RESET_HOLD_MS    = 3000UL;

constexpr uint8_t TOTAL_LCD_PAGES     = 5; // Pages 1-4 Hardware + Page 5 C.O.R.A. AI

// ============================================================================
// 3. HARDWARE OBJECTS & SYSTEM STATE
// ============================================================================
TwoWire* lcdBus        = nullptr;
uint8_t lcdAddr        = 0;
bool lcdReady          = false;
uint8_t lcdPage        = 1;

DHT dht(PIN_DHT, DHT22);
BH1750 lightMeter(0x23);
RTC_DS3231 rtc;
Servo meshServo;

struct SensorData {
  float tempC       = NAN;
  float humidityPct = NAN;
  float soilPct     = NAN;
  int soilRaw       = 0;
  int mq135Raw      = 0;
  float mq135Volts  = 0.0f;
  float lux         = NAN;
  float waterDistCm = NAN;
  bool bh1750Valid  = false;
  bool rtcValid     = false;
  DateTime now;
} sensors;

bool relayState[4]            = {false, false, false, false};
unsigned long relayStartMs[4] = {0, 0, 0, 0};
unsigned long lastPumpOffMs   = 0;
unsigned long lastDhtReadMs   = 0;
unsigned long lastTelemetryMs = 0;
unsigned long lastPollMs      = 0;
unsigned long lastAiPollMs    = 0;
bool wsSubscribed             = false;
bool stateDirty               = false;

bool manualMode               = true;
bool estopLatched             = false;
bool mq135FanOverride         = false;

enum class MeshState { OPEN, CLOSED, OPENING, CLOSING };
MeshState meshState           = MeshState::OPEN;
unsigned long meshMoveStartMs = 0;

volatile bool btnRelayEvent[4]  = {false, false, false, false};
volatile bool btnMeshEvent      = false;
volatile bool btn42PageEvent    = false;
volatile bool btn42ModeEvent    = false;
volatile bool estopResetEvent   = false;

void updateLcd();
void updateStatusRgb();
void getPage1StatusLine(char* outBuf, size_t bufLen);
void sendTelemetryOverWs(const char* eventName);
void postTelemetryToLaravel();
void pollAndAckCommands();
void pollAiSummaryFromLaravel();

// ============================================================================
// 3B. FREERTOS 25ms STABLE-STATE BUTTON FILTER (CORE 0 BACKGROUND TASK)
// ============================================================================
struct DebouncedBtn {
  uint8_t pin;
  bool stableState;
  bool lastRawState;
  unsigned long lastFlipMs;
  unsigned long pressedAtMs;
  bool longConsumed;
};

uint8_t stepDebouncedBtn(DebouncedBtn& b, unsigned long nowMs) {
  bool raw = digitalRead(b.pin);
  if (raw != b.lastRawState) {
    b.lastRawState = raw;
    b.lastFlipMs   = nowMs;
  }
  if ((nowMs - b.lastFlipMs) >= DEBOUNCE_STABLE_MS && raw != b.stableState) {
    b.stableState = raw;
    return (raw == LOW) ? 1 : 2;
  }
  return 0;
}

void buttonScannerTask(void* pvParameters) {
  DebouncedBtn relayBtns[4] = {
    {BTN_PINS[0], HIGH, HIGH, 0, 0, false},
    {BTN_PINS[1], HIGH, HIGH, 0, 0, false},
    {BTN_PINS[2], HIGH, HIGH, 0, 0, false},
    {BTN_PINS[3], HIGH, HIGH, 0, 0, false}
  };
  DebouncedBtn meshBtn = {BTN_MESH, HIGH, HIGH, 0, 0, false};
  DebouncedBtn modeBtn = {BTN_MODE, HIGH, HIGH, 0, 0, false};

  for (;;) {
    unsigned long nowMs = millis();

    for (uint8_t i = 0; i < 4; i++) {
      if (stepDebouncedBtn(relayBtns[i], nowMs) == 1) {
        btnRelayEvent[i] = true;
      }
    }

    if (stepDebouncedBtn(meshBtn, nowMs) == 1) {
      btnMeshEvent = true;
    }

    uint8_t mEdge = stepDebouncedBtn(modeBtn, nowMs);
    if (mEdge == 1) {
      modeBtn.pressedAtMs  = nowMs;
      modeBtn.longConsumed = false;
    } else if (modeBtn.stableState == LOW && !modeBtn.longConsumed) {
      unsigned long heldMs = nowMs - modeBtn.pressedAtMs;
      if (estopLatched) {
        if (digitalRead(BTN_ESTOP) != ESTOP_TRIGGER_LEVEL && heldMs >= BTN42_ESTOP_RESET_MS) {
          modeBtn.longConsumed = true;
          estopResetEvent      = true;
        }
      } else if (heldMs >= BTN42_LONG_MODE_MS) {
        modeBtn.longConsumed = true;
        btn42ModeEvent       = true;
      }
    } else if (mEdge == 2) {
      unsigned long heldMs = nowMs - modeBtn.pressedAtMs;
      if (!estopLatched && !modeBtn.longConsumed && heldMs < BTN42_SHORT_MAX_MS) {
        btn42PageEvent = true;
      }
    }

    vTaskDelay(pdMS_TO_TICKS(5));
  }
}

// ============================================================================
// 4. DIRECT-I2C 20x4 LCD DRIVER (Auto-Finds LCD on GPIO 8/9 OR GPIO 6/7)
// ============================================================================
void lcdWriteRaw(uint8_t data) {
  if (!lcdReady || lcdAddr == 0 || lcdBus == nullptr) return;
  lcdBus->beginTransmission(lcdAddr);
  lcdBus->write(data | 0x08);
  lcdBus->endTransmission();
}

void lcdPulseEnable(uint8_t data) {
  lcdWriteRaw(data | 0x04);
  delayMicroseconds(4);
  lcdWriteRaw(data & ~0x04);
  delayMicroseconds(45);
}

void lcdWrite4Bits(uint8_t nibble, uint8_t mode) {
  uint8_t val = (nibble & 0xF0) | mode;
  lcdWriteRaw(val);
  lcdPulseEnable(val);
}

void lcdSend(uint8_t value, uint8_t mode) {
  lcdWrite4Bits(value & 0xF0, mode);
  lcdWrite4Bits((value << 4) & 0xF0, mode);
}

void lcdCmd(uint8_t cmd) { lcdSend(cmd, 0x00); }

void lcdPrintRow(uint8_t row, const char* text) {
  if (!lcdReady || row > 3) return;
  static const uint8_t rowOffsets[4] = {0x00, 0x40, 0x14, 0x54};

  lcdCmd(0x80 | rowOffsets[row]);
  for (uint8_t col = 0; col < 20; col++) {
    char ch = text[col];
    if (ch == '\0') {
      while (col < 20) {
        lcdSend(' ', 0x01);
        col++;
      }
      break;
    }
    lcdSend((uint8_t)ch, 0x01);
  }
}

uint8_t scanBusForLcd(TwoWire& bus) {
  uint8_t candidates[2] = {0x27, 0x3F};
  for (uint8_t addr : candidates) {
    bus.beginTransmission(addr);
    if (bus.endTransmission() == 0) return addr;
  }
  return 0;
}

void initLcdAuto() {
  uint8_t addr = scanBusForLcd(Wire);
  if (addr != 0) {
    lcdBus  = &Wire;
    lcdAddr = addr;
  } else {
    addr = scanBusForLcd(Wire1);
    if (addr != 0) {
      lcdBus  = &Wire1;
      lcdAddr = addr;
    }
  }

  if (lcdAddr != 0 && lcdBus != nullptr) {
    lcdReady = true;
    delay(50);
    lcdWrite4Bits(0x30, 0); delay(5);
    lcdWrite4Bits(0x30, 0); delay(5);
    lcdWrite4Bits(0x30, 0); delay(1);
    lcdWrite4Bits(0x20, 0);

    lcdCmd(0x28);
    lcdCmd(0x0C);
    lcdCmd(0x06);
    lcdCmd(0x01);
    delay(5);

    Serial.printf("[LCD ] 20x4 I2C LCD initialized at 0x%02X on %s @ 50kHz.\n",
                  lcdAddr, (lcdBus == &Wire) ? "Wire (GPIO 8/9)" : "Wire1 (GPIO 6/7)");
  } else {
    lcdReady = false;
    Serial.println("[WARN] No I2C LCD found at 0x27 or 0x3F on GPIO 8/9 OR GPIO 6/7.");
  }
}

// ============================================================================
// 5. SAFE RELAY & 360° SERVO CONTROL (WITH LOW-TANK INTERLOCK)
// ============================================================================
void initRelaysSafeState() {
  for (uint8_t i = 0; i < 4; i++) {
    pinMode(RELAY_PINS[i], INPUT_PULLUP);
    pinMode(RELAY_PINS[i], OUTPUT);
    digitalWrite(RELAY_PINS[i], RELAY_OFF);
    relayState[i]   = false;
    relayStartMs[i] = 0;
  }
}

bool isTankLowBlocked() {
  return (!isnan(sensors.waterDistCm) && sensors.waterDistCm > tankLowWarnCm);
}

void startMeshMove(bool closeMesh, const char* source) {
  if (estopLatched) return;
  if (closeMesh && (meshState == MeshState::CLOSED || meshState == MeshState::CLOSING)) return;
  if (!closeMesh && (meshState == MeshState::OPEN || meshState == MeshState::OPENING)) return;

  unsigned long durationMs = closeMesh ? MESH_CLOSE_TRAVEL_MS : MESH_OPEN_TRAVEL_MS;
  meshState = closeMesh ? MeshState::CLOSING : MeshState::OPENING;
  meshMoveStartMs = millis();
  meshServo.writeMicroseconds(closeMesh ? SERVO_CLOSE_US : SERVO_OPEN_US);
  stateDirty = true;
  Serial.printf("[MESH] %s started (%s) for %.1fs\n",
                closeMesh ? "CLOSING" : "OPENING", source, durationMs / 1000.0f);
}

void updateMeshServo() {
  if (meshState == MeshState::OPENING || meshState == MeshState::CLOSING) {
    unsigned long targetMs = (meshState == MeshState::CLOSING)
                               ? MESH_CLOSE_TRAVEL_MS
                               : MESH_OPEN_TRAVEL_MS;
    if (millis() - meshMoveStartMs >= targetMs) {
      meshServo.writeMicroseconds(SERVO_STOP_US);
      meshState = (meshState == MeshState::CLOSING) ? MeshState::CLOSED : MeshState::OPEN;
      stateDirty = true;
      Serial.printf("[MESH] Travel complete -> %s\n",
                    meshState == MeshState::CLOSED ? "CLOSED" : "OPEN");
    }
  }
}

void forceAllSafeOff(const char* reason) {
  for (uint8_t i = 0; i < 4; i++) {
    digitalWrite(RELAY_PINS[i], RELAY_OFF);
    relayState[i]   = false;
    relayStartMs[i] = 0;
  }
  mq135FanOverride = false;
  meshServo.writeMicroseconds(SERVO_STOP_US);
  if (meshState == MeshState::OPENING) meshState = MeshState::OPEN;
  if (meshState == MeshState::CLOSING) meshState = MeshState::CLOSED;
  stateDirty = true;
  updateStatusRgb();
  Serial.printf("[SAFE STATE] ALL ACTUATORS OFF -> %s\n", reason);
}

void setRelay(uint8_t ch, bool turnOn, const char* source) {
  if (estopLatched && turnOn) return;

  // Hard Low-Tank Interlock for R1: Water Pump
  if (ch == 0 && turnOn && isTankLowBlocked()) {
    Serial.printf("[SAFE] Blocked R1:Pump (%s) -> Tank Low (%.1fcm > %.1fcm)\n",
                  source, sensors.waterDistCm, tankLowWarnCm);
    return;
  }

  if (turnOn && !relayState[ch]) {
    digitalWrite(RELAY_PINS[ch], RELAY_ON);
    relayState[ch]   = true;
    relayStartMs[ch] = millis();
    stateDirty       = true;
    Serial.printf("[ON ] %s (%s)\n", RELAY_NAMES[ch], source);

    if (ch == 1 && !manualMode) {
      startMeshMove(true, "AUTO LINKED TO EXHAUST FANS ON");
    }
  } else if (!turnOn && relayState[ch]) {
    digitalWrite(RELAY_PINS[ch], RELAY_OFF);
    relayState[ch]   = false;
    relayStartMs[ch] = 0;
    stateDirty       = true;
    if (ch == 0) lastPumpOffMs = millis();
    Serial.printf("[OFF] %s (%s)\n", RELAY_NAMES[ch], source);

    if (ch == 1 && !manualMode) {
      startMeshMove(false, "AUTO LINKED TO EXHAUST FANS OFF");
    }
  }
}

// ============================================================================
// 5B. C.O.R.A. AI SUMMARY PARSER & LARAVEL V1 COMMAND POLL/ACK + REVERB WS
// ============================================================================
void applyAiSummaryJson(JsonObject obj) {
  if (obj["env_score"].is<int>()) {
    coraAi.envScore = obj["env_score"].as<int>();
  } else if (obj["score"].is<int>()) {
    coraAi.envScore = obj["score"].as<int>();
  }

  const char* st = obj["status"] | "";
  if (strlen(st) > 0) {
    strncpy(coraAi.status, st, sizeof(coraAi.status) - 1);
    coraAi.status[sizeof(coraAi.status) - 1] = '\0';
  }

  const char* summary = obj["insight"] | (obj["summary"] | "");
  if (strlen(summary) > 0) {
    size_t len = strlen(summary);
    strncpy(coraAi.line1, summary, 20);
    coraAi.line1[20] = '\0';

    if (len > 20) {
      strncpy(coraAi.line2, summary + 20, 20);
      coraAi.line2[20] = '\0';
    } else {
      coraAi.line2[0] = '\0';
    }
    coraAi.synced = true;
  }
}

void pollAiSummaryFromLaravel() {
  if (WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  if (!beginDualHttp(http, apiAiSummaryUrl, useCloudMode ? 3000 : 1200)) return;
  http.addHeader("Accept", "application/json");
  http.addHeader("X-API-Key", deviceApiKey);

  int code = http.GET();
  if (code == 200) {
    String payload = http.getString();
    JsonDocument doc;
    if (!deserializeJson(doc, payload)) {
      applyAiSummaryJson(doc.as<JsonObject>());
      if (lcdPage == 5) updateLcd();
      Serial.printf("[AI  ] Synced Score:%d%% Status:%s\n", coraAi.envScore, coraAi.status);
    }
  }
  http.end();
}

void sendV1CommandAck(int commandId, const char* equipmentKey, bool isOn, const char* source) {
  if (WiFi.status() != WL_CONNECTED) return;

  JsonDocument doc;
  if (commandId > 0) doc["command_id"] = commandId;
  doc["equipment_key"] = equipmentKey;
  doc["is_on"]         = isOn;
  doc["source"]        = source;

  String body;
  serializeJson(doc, body);

  HTTPClient http;
  if (!beginDualHttp(http, apiV1AckUrl, useCloudMode ? 3000 : 1500)) return;
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Accept", "application/json");
  http.addHeader("X-API-Key", deviceApiKey);

  int code = http.POST(body);
  if (code > 0) {
    Serial.printf("[ACK ] cmd=%d key=%s is_on=%s -> HTTP %d\n",
                  commandId, equipmentKey, isOn ? "true" : "false", code);
  } else {
    Serial.printf("[ACK ] Failed for cmd=%d: %s\n", commandId, http.errorToString(code).c_str());
  }
  http.end();
}

void executePolledCommand(int commandId, const char* key, const char* action) {
  Serial.printf("[POLL] Command #%d -> key='%s' action='%s'\n", commandId, key, action);

  if (strcmp(key, "system") == 0 || strcmp(action, "EMERGENCY_STOP") == 0 || strcmp(action, "EMERGENCY_RELEASE") == 0) {
    if (strcmp(action, "EMERGENCY_STOP") == 0) {
      estopLatched = true;
      manualMode   = true;
      lcdPage      = 1;
      forceAllSafeOff("WEB V1 EMERGENCY_STOP");
      updateLcd();
      sendV1CommandAck(commandId, "system", false, "emergency");
    } else if (strcmp(action, "EMERGENCY_RELEASE") == 0) {
      if (digitalRead(BTN_ESTOP) != ESTOP_TRIGGER_LEVEL) {
        estopLatched = false;
        manualMode   = true;
        stateDirty   = true;
        updateLcd();
        updateStatusRgb();
        Serial.println("[POLL] Emergency release confirmed -> MANUAL mode.");
      }
      sendV1CommandAck(commandId, "system", false, "emergency");
    }
    return;
  }

  if (strcmp(key, "mode") == 0 || strcmp(key, "system_mode") == 0) {
    manualMode = (strcasecmp(action, "MANUAL") == 0 || strcasecmp(action, "OFF") == 0);
    stateDirty = true;
    updateLcd();
    sendV1CommandAck(commandId, key, !manualMode, manualMode ? "manual" : "auto");
    return;
  }

  bool turnOn = (strcasecmp(action, "ON") == 0);

  if (estopLatched) {
    Serial.println("[POLL] E-Stop latched; acknowledging actual OFF state.");
    sendV1CommandAck(commandId, key, false, "emergency");
    return;
  }

  if (strcmp(key, "water_pump") == 0 || strcmp(key, "pump") == 0 || strcmp(key, "r1") == 0) {
    manualMode = true;
    setRelay(0, turnOn, "WEB/AI V1 POLL");
    updateLcd();
    sendV1CommandAck(commandId, key, relayState[0], "manual");
  } else if (strcmp(key, "ventilation_fans") == 0 || strcmp(key, "exhaust_fan") == 0 || strcmp(key, "exhaust_fans") == 0 || strcmp(key, "r2") == 0) {
    manualMode = true;
    setRelay(1, turnOn, "WEB/AI V1 POLL");
    updateLcd();
    sendV1CommandAck(commandId, key, relayState[1], "manual");
  } else if (strcmp(key, "grow_lights") == 0 || strcmp(key, "grow_light") == 0 || strcmp(key, "r3") == 0) {
    manualMode = true;
    setRelay(2, turnOn, "WEB/AI V1 POLL");
    updateLcd();
    sendV1CommandAck(commandId, key, relayState[2], "manual");
  } else if (strcmp(key, "humidifier") == 0 || strcmp(key, "r4") == 0) {
    manualMode = true;
    setRelay(3, turnOn, "WEB/AI V1 POLL");
    updateLcd();
    sendV1CommandAck(commandId, key, relayState[3], "manual");
  } else if (strcmp(key, "mesh_cover") == 0 || strcmp(key, "shade_mesh") == 0) {
    manualMode = true;
    startMeshMove(turnOn, "WEB/AI V1 POLL");
    updateLcd();
    sendV1CommandAck(commandId, key, turnOn, "manual");
  } else {
    Serial.printf("[POLL] Unknown v1 equipment_key: '%s'\n", key);
  }
}

void pollAndAckCommands() {
  if (WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  if (!beginDualHttp(http, apiV1PollUrl, useCloudMode ? 2500 : 1000)) return;
  http.addHeader("Accept", "application/json");
  http.addHeader("X-API-Key", deviceApiKey);

  int code = http.GET();
  if (code == 200) {
    String payload = http.getString();
    JsonDocument doc;
    if (!deserializeJson(doc, payload)) {
      bool serverLocked = doc["emergency_locked"] | false;
      if (serverLocked && !estopLatched) {
        estopLatched = true;
        manualMode   = true;
        lcdPage      = 1;
        forceAllSafeOff("SERVER EMERGENCY_LOCKED");
        updateLcd();
      }

      // Optional embedded AI summary in poll payload
      if (doc["ai_summary"].is<JsonObject>()) {
        applyAiSummaryJson(doc["ai_summary"].as<JsonObject>());
      }

      JsonArray cmds = doc["commands"].as<JsonArray>();
      for (JsonObject cmd : cmds) {
        int cmdId         = cmd["command_id"] | 0;
        const char* eqKey = cmd["equipment_key"] | "";
        const char* act   = cmd["action"] | "";
        executePolledCommand(cmdId, eqKey, act);
      }
    }
  }
  http.end();
}

void populateTelemetryObject(JsonObject data) {
  char statusLine[24];
  getPage1StatusLine(statusLine, sizeof(statusLine));
  bool meshClosed = (meshState == MeshState::CLOSED || meshState == MeshState::CLOSING);

  data["device_id"]       = deviceId;
  data["device_uid"]      = deviceId;
  data["mode"]            = manualMode ? "manual" : "auto";
  data["source"]          = estopLatched ? "emergency" : (manualMode ? "manual" : "auto");
  data["manual_override"] = manualMode;
  data["estop"]           = estopLatched;
  data["emergency_stop"]= estopLatched;
  data["net_mode"]      = useCloudMode ? "online" : "local";
  data["status"]        = statusLine;

  if (!isnan(sensors.tempC))       data["temperature"]    = roundf(sensors.tempC * 10.0f) / 10.0f;
  if (!isnan(sensors.humidityPct)) data["humidity"]       = roundf(sensors.humidityPct * 10.0f) / 10.0f;
  if (!isnan(sensors.soilPct))     data["soil_moisture"]  = roundf(sensors.soilPct * 10.0f) / 10.0f;
  data["soil_raw"]      = sensors.soilRaw;
  data["gas_raw"]       = sensors.mq135Raw;
  data["air_volts"]     = roundf(sensors.mq135Volts * 100.0f) / 100.0f;
  data["air_quality"]   = roundf(sensors.mq135Volts * 100.0f) / 100.0f;
  if (!isnan(sensors.lux)) {
    data["lux"]         = roundf(sensors.lux);
    data["light_level"] = roundf(sensors.lux);
  }
  if (!isnan(sensors.waterDistCm)) {
    data["water_level_cm"] = roundf(sensors.waterDistCm * 10.0f) / 10.0f;
    data["water_level"]    = roundf(sensors.waterDistCm * 10.0f) / 10.0f;
  }

  JsonObject actuators      = data["actuators"].to<JsonObject>();
  actuators["pump"]         = relayState[0];
  actuators["water_pump"]   = relayState[0];
  actuators["exhaust_fan"]  = relayState[1];
  actuators["exhaust_fans"] = relayState[1];
  actuators["grow_light"]   = relayState[2];
  actuators["grow_lights"]  = relayState[2];
  actuators["humidifier"]   = relayState[3];
  actuators["shade_mesh"]   = meshClosed;
}

void postTelemetryToLaravel() {
  if (WiFi.status() != WL_CONNECTED) return;

  JsonDocument doc;
  populateTelemetryObject(doc.to<JsonObject>());

  String jsonBody;
  serializeJson(doc, jsonBody);

  HTTPClient http;
  if (!beginDualHttp(http, apiTelemetryUrl, useCloudMode ? 3000 : 1500)) return;
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Accept", "application/json");
  http.addHeader("X-API-Key", deviceApiKey);
  http.addHeader("X-Device-Key", deviceApiKey);

  int httpCode = http.POST(jsonBody);
  if (httpCode > 0) {
    Serial.printf("[HTTP][%s] Telemetry saved -> HTTP %d\n",
                  useCloudMode ? "CLOUD" : "LOCAL", httpCode);
    if (httpCode >= 400) {
      Serial.println(http.getString());
    }
  } else {
    Serial.printf("[HTTP][%s] POST failed: %s\n",
                  useCloudMode ? "CLOUD" : "LOCAL", http.errorToString(httpCode).c_str());
  }
  http.end();
}

void handleRemoteEquipmentCommand(const char* actuator, bool state) {
  Serial.printf("[WS-CMD] Received actuator='%s' state=%s\n",
                actuator, state ? "true" : "false");

  if (strcmp(actuator, "emergency_stop") == 0) {
    if (state) {
      estopLatched = true;
      manualMode   = true;
      lcdPage      = 1;
      forceAllSafeOff("REMOTE WEB E-STOP");
      updateLcd();
    } else if (digitalRead(BTN_ESTOP) != ESTOP_TRIGGER_LEVEL) {
      estopLatched = false;
      manualMode   = true;
      stateDirty   = true;
      updateLcd();
      updateStatusRgb();
      Serial.println("[WS-CMD] Remote E-Stop unlocked -> MANUAL mode.");
    }
    return;
  }

  if (estopLatched) return;

  if (strcmp(actuator, "mode") == 0 || strcmp(actuator, "auto_mode") == 0) {
    manualMode = !state;
    stateDirty = true;
    updateLcd();
    return;
  }

  if (strcmp(actuator, "pump") == 0 || strcmp(actuator, "water_pump") == 0 || strcmp(actuator, "r1") == 0) {
    manualMode = true;
    setRelay(0, state, "WEB/AI REVERB");
    updateLcd();
  } else if (strcmp(actuator, "exhaust_fan") == 0 || strcmp(actuator, "exhaust_fans") == 0 || strcmp(actuator, "ventilation_fans") == 0 || strcmp(actuator, "r2") == 0) {
    manualMode = true;
    setRelay(1, state, "WEB/AI REVERB");
    updateLcd();
  } else if (strcmp(actuator, "grow_light") == 0 || strcmp(actuator, "grow_lights") == 0 || strcmp(actuator, "r3") == 0) {
    manualMode = true;
    setRelay(2, state, "WEB/AI REVERB");
    updateLcd();
  } else if (strcmp(actuator, "humidifier") == 0 || strcmp(actuator, "r4") == 0) {
    manualMode = true;
    setRelay(3, state, "WEB/AI REVERB");
    updateLcd();
  } else if (strcmp(actuator, "shade_mesh") == 0 || strcmp(actuator, "mesh_cover") == 0) {
    manualMode = true;
    startMeshMove(state, "WEB/AI REVERB");
    updateLcd();
  }
}

void subscribeToReverbChannel() {
  JsonDocument doc;
  doc["event"] = "pusher:subscribe";
  doc["data"]["channel"] = reverbChannelName;

  String out;
  serializeJson(doc, out);
  webSocket.sendTXT(out);
}

void sendTelemetryOverWs(const char* eventName) {
  if (!webSocket.isConnected() || !wsSubscribed) return;

  JsonDocument doc;
  doc["event"]   = eventName;
  doc["channel"] = reverbChannelName;
  populateTelemetryObject(doc["data"].to<JsonObject>());

  String out;
  serializeJson(doc, out);
  webSocket.sendTXT(out);
}

void onWebSocketEvent(WStype_t type, uint8_t* payload, size_t length) {
  switch (type) {
    case WStype_CONNECTED:
      wsSubscribed = false;
      Serial.printf("[WS  ] Connected to %s Reverb -> Subscribing...\n",
                    useCloudMode ? "CLOUD" : "LOCAL");
      subscribeToReverbChannel();
      break;

    case WStype_DISCONNECTED:
      wsSubscribed = false;
      Serial.println("[WS  ] Disconnected from Reverb (auto-retrying)...");
      break;

    case WStype_TEXT: {
      JsonDocument doc;
      DeserializationError err = deserializeJson(doc, payload, length);
      if (err) return;

      const char* event = doc["event"] | "";

      if (strcmp(event, "pusher_internal:subscription_succeeded") == 0) {
        wsSubscribed = true;
        stateDirty   = true;
        Serial.printf("[WS  ] Subscribed to channel '%s'\n", reverbChannelName.c_str());
      } else if (strcmp(event, "pusher:ping") == 0) {
        webSocket.sendTXT("{\"event\":\"pusher:pong\",\"data\":{}}");
      } else if (strcmp(event, "equipment.command") == 0) {
        if (doc["data"].is<const char*>()) {
          JsonDocument inner;
          if (!deserializeJson(inner, doc["data"].as<const char*>())) {
            const char* actuator = inner["actuator"] | "";
            bool state           = inner["state"] | false;
            handleRemoteEquipmentCommand(actuator, state);
          }
        } else if (doc["data"].is<JsonObject>()) {
          const char* actuator = doc["data"]["actuator"] | "";
          bool state           = doc["data"]["state"] | false;
          handleRemoteEquipmentCommand(actuator, state);
        }
      } else if (strcmp(event, "ai.summary") == 0) {
        if (doc["data"].is<const char*>()) {
          JsonDocument inner;
          if (!deserializeJson(inner, doc["data"].as<const char*>())) {
            applyAiSummaryJson(inner.as<JsonObject>());
            if (lcdPage == 5) updateLcd();
          }
        } else if (doc["data"].is<JsonObject>()) {
          applyAiSummaryJson(doc["data"].as<JsonObject>());
          if (lcdPage == 5) updateLcd();
        }
      }
      break;
    }

    default:
      break;
  }
}

void toggleNetworkMode() {
  useCloudMode = !useCloudMode;
  prefs.begin("cora", false);
  prefs.putBool("cloud_mode", useCloudMode);
  prefs.end();

  wsSubscribed = false;
  rebuildEndpointsAndSocket();
  updateLcd();
  updateStatusRgb();
  Serial.printf("[NET ] Switched active target to %s\n",
                useCloudMode ? "ONLINE (Laravel Cloud)" : "LOCAL (LAN)");
}

void onPortalEntered(WiFiManager* myWiFiManager) {
  setRgbColor(RGB_LEVEL, 0, RGB_LEVEL);
  Serial.printf("[WIFI] Portal active! Connect to SSID '%s' (Pass: '%s') -> http://192.168.4.1\n",
                AP_PORTAL_SSID, AP_PORTAL_PASS);
}

void initWifiAndReverb() {
  prefs.begin("cora", false);
  useCloudMode       = prefs.getBool("cloud_mode", false);
  String sLocalIp    = prefs.getString("local_ip", "192.168.8.101");
  String sLocalKey   = prefs.getString("local_key", "cora-local-key");
  String sCloudApp   = prefs.getString("cloud_app", "greenhouse-web.laravel.cloud");
  String sCloudWs    = prefs.getString("cloud_ws", "ws-greenhouse-web.laravel.cloud");
  String sCloudKey   = prefs.getString("cloud_key", "replace_with_cloud_reverb_key");
  String sDevId      = prefs.getString("dev_id", "esp32-01");
  String sDevApiKey  = prefs.getString("dev_key", "cora_esp32_01_secret_key_2026_abcdef");
  String sAiPath     = prefs.getString("ai_path", "/api/esp32/tft-summary");
  String sBanner     = prefs.getString("banner", "BSIT NT 3101");
  maxPumpRuntimeMs   = prefs.getULong("pump_cap", 8000UL);
  tankLowWarnCm      = prefs.getFloat("tank_warn", 15.0f);
  prefs.end();

  strncpy(localServerHost, sLocalIp.c_str(),   sizeof(localServerHost) - 1);
  strncpy(localReverbKey,  sLocalKey.c_str(),  sizeof(localReverbKey) - 1);
  strncpy(cloudAppHost,    sCloudApp.c_str(),  sizeof(cloudAppHost) - 1);
  strncpy(cloudReverbHost, sCloudWs.c_str(),   sizeof(cloudReverbHost) - 1);
  strncpy(cloudReverbKey,  sCloudKey.c_str(),  sizeof(cloudReverbKey) - 1);
  strncpy(deviceId,        sDevId.c_str(),     sizeof(deviceId) - 1);
  strncpy(deviceApiKey,    sDevApiKey.c_str(), sizeof(deviceApiKey) - 1);
  strncpy(aiSummaryPath,   sAiPath.c_str(),    sizeof(aiSummaryPath) - 1);
  strncpy(lcdFooterBanner, sBanner.c_str(),    sizeof(lcdFooterBanner) - 1);

  char modeBuf[12];
  char pumpCapBuf[12];
  char tankWarnBuf[12];
  snprintf(modeBuf,     sizeof(modeBuf),     "%s", useCloudMode ? "online" : "local");
  snprintf(pumpCapBuf,  sizeof(pumpCapBuf),  "%lu", maxPumpRuntimeMs);
  snprintf(tankWarnBuf, sizeof(tankWarnBuf), "%.1f", tankLowWarnCm);

  WiFiManager wm;
  wm.setConfigPortalTimeout(180);
  wm.setAPCallback(onPortalEntered);

  // Fillable Portal Parameters (Editable at http://192.168.4.1)
  WiFiManagerParameter p_mode("net_mode", "Mode (local or online)", modeBuf, 10);
  WiFiManagerParameter p_local_ip("local_ip", "Local Laptop IP", localServerHost, 47);
  WiFiManagerParameter p_local_key("local_key", "Local Reverb Key", localReverbKey, 47);
  WiFiManagerParameter p_cloud_app("cloud_app", "Cloud App Domain (no https://)", cloudAppHost, 79);
  WiFiManagerParameter p_cloud_ws("cloud_ws", "Cloud Reverb Host (no wss://)", cloudReverbHost, 79);
  WiFiManagerParameter p_cloud_key("cloud_key", "Cloud Reverb App Key", cloudReverbKey, 47);
  WiFiManagerParameter p_dev_id("dev_id", "Device ID (e.g. esp32-01)", deviceId, 31);
  WiFiManagerParameter p_dev_key("dev_key", "Device API Key (X-API-Key)", deviceApiKey, 63);
  WiFiManagerParameter p_ai_path("ai_path", "AI Summary Endpoint Path", aiSummaryPath, 63);
  WiFiManagerParameter p_pump_cap("pump_cap", "Max Pump Runtime (ms)", pumpCapBuf, 10);
  WiFiManagerParameter p_tank_warn("tank_warn", "Tank Low Cutoff (cm)", tankWarnBuf, 10);
  WiFiManagerParameter p_banner("banner", "LCD Footer Text (20 chars)", lcdFooterBanner, 20);

  wm.addParameter(&p_mode);
  wm.addParameter(&p_local_ip);
  wm.addParameter(&p_local_key);
  wm.addParameter(&p_cloud_app);
  wm.addParameter(&p_cloud_ws);
  wm.addParameter(&p_cloud_key);
  wm.addParameter(&p_dev_id);
  wm.addParameter(&p_dev_key);
  wm.addParameter(&p_ai_path);
  wm.addParameter(&p_pump_cap);
  wm.addParameter(&p_tank_warn);
  wm.addParameter(&p_banner);

  if (lcdReady) {
    lcdPrintRow(0, "WiFi Setup Portal   ");
    lcdPrintRow(1, "AP:Project-CORA-Setu");
    lcdPrintRow(2, "Pass: cora2026setup ");
    lcdPrintRow(3, "Open 192.168.4.1    ");
  }

  if (!wm.autoConnect(AP_PORTAL_SSID, AP_PORTAL_PASS)) {
    Serial.println("[WIFI] Portal timeout on boot (hardware runs offline).");
  } else {
    useCloudMode = (strcasecmp(p_mode.getValue(), "online") == 0 ||
                    strcasecmp(p_mode.getValue(), "cloud") == 0);
    strncpy(localServerHost, p_local_ip.getValue(),  sizeof(localServerHost) - 1);
    strncpy(localReverbKey,  p_local_key.getValue(), sizeof(localReverbKey) - 1);
    strncpy(cloudAppHost,    p_cloud_app.getValue(), sizeof(cloudAppHost) - 1);
    strncpy(cloudReverbHost, p_cloud_ws.getValue(),  sizeof(cloudReverbHost) - 1);
    strncpy(cloudReverbKey,  p_cloud_key.getValue(), sizeof(cloudReverbKey) - 1);
    strncpy(deviceId,        p_dev_id.getValue(),    sizeof(deviceId) - 1);
    strncpy(deviceApiKey,    p_dev_key.getValue(),   sizeof(deviceApiKey) - 1);
    strncpy(aiSummaryPath,   p_ai_path.getValue(),   sizeof(aiSummaryPath) - 1);
    strncpy(lcdFooterBanner, p_banner.getValue(),    sizeof(lcdFooterBanner) - 1);

    long parsedPump = atol(p_pump_cap.getValue());
    if (parsedPump >= 1000L && parsedPump <= 60000L) {
      maxPumpRuntimeMs = (unsigned long)parsedPump;
    }

    float parsedTank = atof(p_tank_warn.getValue());
    if (parsedTank >= 2.0f && parsedTank <= 200.0f) {
      tankLowWarnCm = parsedTank;
    }

    prefs.begin("cora", false);
    prefs.putBool("cloud_mode", useCloudMode);
    prefs.putString("local_ip", localServerHost);
    prefs.putString("local_key", localReverbKey);
    prefs.putString("cloud_app", cloudAppHost);
    prefs.putString("cloud_ws", cloudReverbHost);
    prefs.putString("cloud_key", cloudReverbKey);
    prefs.putString("dev_id", deviceId);
    prefs.putString("dev_key", deviceApiKey);
    prefs.putString("ai_path", aiSummaryPath);
    prefs.putString("banner", lcdFooterBanner);
    prefs.putULong("pump_cap", maxPumpRuntimeMs);
    prefs.putFloat("tank_warn", tankLowWarnCm);
    prefs.end();

    Serial.printf("[WIFI] Connected! ESP32 IP: %s\n", WiFi.localIP().toString().c_str());
  }

  WiFi.setSleep(false);
  webSocket.onEvent(onWebSocketEvent);
  rebuildEndpointsAndSocket();
  updateStatusRgb();
}

// ============================================================================
// 6. SENSOR ACQUISITION & 12-HOUR TIME HELPER
// ============================================================================
void formatTime12Hour(const DateTime& dt, char* outBuf, size_t bufLen) {
  uint8_t hr24 = dt.hour();
  bool isPm    = (hr24 >= 12);
  uint8_t hr12 = hr24 % 12;
  if (hr12 == 0) hr12 = 12;
  snprintf(outBuf, bufLen, "%2u:%02u%s", hr12, dt.minute(), isPm ? "PM" : "AM");
}

float readUltrasonicCm() {
  digitalWrite(PIN_US_TRIG, LOW);
  delayMicroseconds(2);
  digitalWrite(PIN_US_TRIG, HIGH);
  delayMicroseconds(10);
  digitalWrite(PIN_US_TRIG, LOW);

  unsigned long duration = pulseIn(PIN_US_ECHO, HIGH, 12000UL);
  if (duration == 0) return NAN;
  return (duration * 0.0343f) / 2.0f;
}

void updateSensors() {
  unsigned long nowMs = millis();

  sensors.waterDistCm = readUltrasonicCm();

  long soilSum = 0;
  for (int i = 0; i < 16; i++) {
    soilSum += analogRead(PIN_SOIL_ADC);
  }
  sensors.soilRaw = soilSum / 16;
  float mappedSoil = map(sensors.soilRaw, SOIL_RAW_DRY, SOIL_RAW_WET, 0, 100);
  sensors.soilPct = constrain(mappedSoil, 0.0f, 100.0f);

  sensors.mq135Raw   = analogRead(PIN_MQ135_ADC);
  uint32_t mqMv      = analogReadMilliVolts(PIN_MQ135_ADC);
  sensors.mq135Volts = mqMv / 1000.0f;

  if (lastDhtReadMs == 0 || (nowMs - lastDhtReadMs >= DHT_MIN_INTERVAL_MS)) {
    lastDhtReadMs = nowMs;
    float t = dht.readTemperature();
    float h = dht.readHumidity();
    if (!isnan(t)) sensors.tempC = t;
    if (!isnan(h)) sensors.humidityPct = h;
  }

  if (sensors.bh1750Valid) {
    float luxReading = lightMeter.readLightLevel();
    if (luxReading >= 0.0f) {
      sensors.lux = luxReading;
    }
  }

  if (sensors.rtcValid) {
    sensors.now = rtc.now();
  }
}

// ============================================================================
// 7. BOOT SELF-DIAGNOSTIC CHECK
// ============================================================================
void runBootSelfCheck() {
  bool dhtOk   = (!isnan(sensors.tempC) && !isnan(sensors.humidityPct));
  bool bhOk    = sensors.bh1750Valid;
  bool rtcOk   = (sensors.rtcValid && !rtc.lostPower());
  bool soilOk  = (sensors.soilRaw >= 10 && sensors.soilRaw <= 3800);
  bool mqOk    = (sensors.mq135Volts >= 0.02f && sensors.mq135Volts <= 2.80f);
  bool usOk    = (!isnan(sensors.waterDistCm) && sensors.waterDistCm > 1.0f && sensors.waterDistCm < 300.0f);
  bool estopOk = !estopLatched;

  bool allFine = (dhtOk && bhOk && rtcOk && soilOk && mqOk && usOk && estopOk);

  if (allFine) {
    Serial.println("[BOOT CHECK] ALL 10 SUBSYSTEMS OK -> Blinking R3:Grow Lights twice.");
    setRgbColor(0, RGB_LEVEL, 0);
    if (lcdReady) {
      lcdPrintRow(0, "Project Cora        ");
      lcdPrintRow(1, "BOOT CHECK: ALL OK! ");
      lcdPrintRow(2, "All 10 Systems Ready");
      lcdPrintRow(3, lcdFooterBanner);
    }

    for (uint8_t b = 0; b < 2; b++) {
      digitalWrite(RELAY_PINS[2], RELAY_ON);
      delay(300);
      digitalWrite(RELAY_PINS[2], RELAY_OFF);
      delay(300);
    }
    delay(600);
  } else {
    Serial.println("[BOOT CHECK] ISSUE(S) DETECTED:");
    setRgbColor(RGB_LEVEL, RGB_LEVEL / 2, 0);
    if (!dhtOk)   Serial.println("  - DHT22 (GPIO 4): NaN / No response");
    if (!bhOk)    Serial.println("  - BH1750 (0x23): Not found on I2C");
    if (!rtcOk)   Serial.println("  - DS3231 RTC (0x68): Missing or battery lost power");
    if (!soilOk)  Serial.printf("  - Soil Sensor (GPIO 1): Out-of-range ADC (%d)\n", sensors.soilRaw);
    if (!mqOk)    Serial.printf("  - MQ-135 (GPIO 2): Out-of-range voltage (%.2fV)\n", sensors.mq135Volts);
    if (!usOk)    Serial.println("  - HC-SR04 (GPIO 10/11): No echo / Out of range");
    if (!estopOk) Serial.println("  - E-Stop (GPIO 40): Pressed / Tripped at boot");

    if (lcdReady) {
      char r1[22], r2[22], r3[22];
      snprintf(r1, sizeof(r1), "DHT:%s BH:%s RTC:%s",
               dhtOk ? "OK " : "ERR",
               bhOk  ? "OK " : "ERR",
               rtcOk ? "OK " : "ERR");
      snprintf(r2, sizeof(r2), "SOL:%s MQ:%s US:%s",
               soilOk ? "OK " : "ERR",
               mqOk   ? "OK " : "ERR",
               usOk   ? "OK " : "ERR");
      snprintf(r3, sizeof(r3), "ESTOP:%s (Chk Wire)",
               estopOk ? "OK " : "TRIP");

      lcdPrintRow(0, "! BOOT CHECK ISSUE !");
      lcdPrintRow(1, r1);
      lcdPrintRow(2, r2);
      lcdPrintRow(3, r3);
      delay(4000);
    }
  }
}

// ============================================================================
// 8. AUTOMATION & HARD SAFETY WATCHDOGS
// ============================================================================
void enforceSafetyWatchdogs() {
  unsigned long nowMs = millis();

  if (relayState[0]) {
    if (nowMs - relayStartMs[0] >= maxPumpRuntimeMs) {
      setRelay(0, false, "SAFETY CAP: MAX PUMP");
    } else if (isTankLowBlocked()) {
      setRelay(0, false, "SAFETY CUTOFF: TANK LOW");
    }
  }

  if (relayState[3] && (nowMs - relayStartMs[3] >= MAX_HUMID_RUNTIME_MS)) {
    setRelay(3, false, "SAFETY CAP: 3m MAX HUMID");
  }
}

void runAutomation() {
  if (manualMode || estopLatched) return;

  unsigned long nowMs = millis();

  bool isDaytime = true;
  if (sensors.rtcValid) {
    uint8_t hr = sensors.now.hour();
    isDaytime = (hr >= DAY_START_HOUR && hr < DAY_END_HOUR);
  }

  bool cooldownDone = (lastPumpOffMs == 0) || (nowMs - lastPumpOffMs >= PUMP_COOLDOWN_MS);
  if (!relayState[0] && cooldownDone && !isTankLowBlocked() && sensors.soilPct < SOIL_DRY_TRIGGER_PCT) {
    setRelay(0, true, "AUTO: SOIL DRY (<35%)");
  } else if (relayState[0] && sensors.soilPct >= SOIL_WET_STOP_PCT) {
    setRelay(0, false, "AUTO: SOIL TARGET (>=55%)");
  }

  if (nowMs >= MQ135_WARMUP_LOCKOUT_MS) {
    if (!mq135FanOverride && sensors.mq135Volts >= MQ135_FAN_ON_V) {
      mq135FanOverride = true;
      Serial.printf("[AIR ] MQ-135 alarm (%.2fV >= %.2fV) -> Forcing R2 Exhaust Fans ON\n",
                    sensors.mq135Volts, MQ135_FAN_ON_V);
    } else if (mq135FanOverride && sensors.mq135Volts <= MQ135_FAN_OFF_V) {
      mq135FanOverride = false;
      Serial.printf("[AIR ] MQ-135 recovered (%.2fV <= %.2fV) -> Releasing fan override\n",
                    sensors.mq135Volts, MQ135_FAN_OFF_V);
    }
  }

  bool climateNeedFan = false;
  bool climateStopFan = true;
  if (!isnan(sensors.tempC) && !isnan(sensors.humidityPct)) {
    climateNeedFan = (sensors.tempC >= TEMP_FAN_ON_C) || (sensors.humidityPct >= HUMID_EXHAUST_ON_PCT);
    climateStopFan = (sensors.tempC <= TEMP_FAN_OFF_C) && (sensors.humidityPct < (HUMID_EXHAUST_ON_PCT - 5.0f));
  }

  if (!relayState[1] && (climateNeedFan || mq135FanOverride)) {
    setRelay(1, true, mq135FanOverride ? "AUTO: MQ-135 AIR ALARM" : "AUTO: HEAT/HUMID HIGH");
  } else if (relayState[1] && climateStopFan && !mq135FanOverride) {
    setRelay(1, false, "AUTO: CLIMATE & AIR OK");
  }

  if (sensors.bh1750Valid && !isnan(sensors.lux)) {
    if (isDaytime && !relayState[2] && sensors.lux < LUX_LIGHTS_ON) {
      setRelay(2, true, "AUTO: LOW LUX (<350)");
    } else if ((!isDaytime || sensors.lux > LUX_LIGHTS_OFF) && relayState[2]) {
      setRelay(2, false, isDaytime ? "AUTO: SUFFICIENT LUX (>650)" : "AUTO: NIGHT WINDOW");
    }
  }

  if (!isnan(sensors.humidityPct)) {
    if (!relayState[3] && sensors.humidityPct < HUMID_LOW_ON_PCT) {
      setRelay(3, true, "AUTO: LOW HUMIDITY (<55%)");
    } else if (relayState[3] && sensors.humidityPct >= HUMID_HIGH_OFF_PCT) {
      setRelay(3, false, "AUTO: HUMIDITY OK (>=68%)");
    }
  }
}

// ============================================================================
// 9. HARDWARE E-STOP (NO), RTOS BUTTON EVENT DISPATCHER, SERIAL & 5-PAGE LCD
// ============================================================================
void checkEmergencyStop() {
  static unsigned long estopTrigStartMs = 0;
  static int lastReportedPinState       = -1;

  int pinVal = digitalRead(BTN_ESTOP);

  if (pinVal != lastReportedPinState) {
    lastReportedPinState = pinVal;
    Serial.printf("[ESTOP-PIN40] NO button state -> %s\n",
                  pinVal == HIGH ? "HIGH (RELEASED/OK)" : "LOW (PRESSED/TRIPPED)");
  }

  if (pinVal == ESTOP_TRIGGER_LEVEL) {
    if (estopTrigStartMs == 0) {
      estopTrigStartMs = millis();
    } else if (!estopLatched && (millis() - estopTrigStartMs >= ESTOP_DEBOUNCE_MS)) {
      estopLatched = true;
      manualMode   = true;
      lcdPage      = 1;
      forceAllSafeOff("GPIO40 NO E-STOP PRESSED");
      updateLcd();
      Serial.println("[ESTOP] LATCHED (ERR 000)! Release GPIO40 and hold GPIO42 2s (or send 'R') to reset.");
    }
  } else {
    estopTrigStartMs = 0;
  }

  if (estopResetEvent) {
    estopResetEvent = false;
    if (estopLatched && digitalRead(BTN_ESTOP) != ESTOP_TRIGGER_LEVEL) {
      estopLatched = false;
      manualMode   = true;
      stateDirty   = true;
      updateLcd();
      updateStatusRgb();
      Serial.println("[ESTOP] Latch cleared via GPIO42 2.0s hold. System active in MANUAL mode.");
    }
  }
}

void checkWifiResetButton() {
  static unsigned long bootHoldStartMs = 0;
  if (digitalRead(BTN_WIFI_RESET) == LOW) {
    if (bootHoldStartMs == 0) {
      bootHoldStartMs = millis();
    } else if (millis() - bootHoldStartMs >= WIFI_RESET_HOLD_MS) {
      Serial.println("[WIFI] BOOT button (GPIO 0) held 3s -> Resetting Wi-Fi portal...");
      setRgbColor(RGB_LEVEL, 0, RGB_LEVEL);
      WiFiManager wm;
      wm.resetSettings();
      delay(300);
      ESP.restart();
    }
  } else {
    bootHoldStartMs = 0;
  }
}

void processButtonEvents() {
  if (estopLatched) {
    for (uint8_t i = 0; i < 4; i++) btnRelayEvent[i] = false;
    btnMeshEvent   = false;
    btn42PageEvent = false;
    btn42ModeEvent = false;
    return;
  }

  if (btn42ModeEvent) {
    btn42ModeEvent = false;
    manualMode     = !manualMode;
    stateDirty     = true;
    updateLcd();
    Serial.printf("[MODE] GPIO42 Long Press -> Switched to %s\n", manualMode ? "MANUAL" : "AUTO");
  }

  if (btn42PageEvent) {
    btn42PageEvent = false;
    lcdPage = (lcdPage % TOTAL_LCD_PAGES) + 1;
    updateLcd();
    Serial.printf("[LCD ] GPIO42 Short Press -> Page [%u/%u]\n", lcdPage, TOTAL_LCD_PAGES);
  }

  for (uint8_t i = 0; i < 4; i++) {
    if (btnRelayEvent[i]) {
      btnRelayEvent[i] = false;
      if (!manualMode) {
        Serial.println("[INFO] Hold GPIO42 (1.2s) to enter MANUAL mode for button overrides.");
      } else {
        setRelay(i, !relayState[i], "MANUAL BTN");
        updateLcd();
      }
    }
  }

  if (btnMeshEvent) {
    btnMeshEvent = false;
    if (!manualMode) {
      Serial.println("[INFO] Hold GPIO42 (1.2s) to enter MANUAL mode for mesh override.");
    } else {
      bool shouldClose = (meshState == MeshState::OPEN || meshState == MeshState::OPENING);
      startMeshMove(shouldClose, "MANUAL BTN (SERVO ONLY)");
      updateLcd();
    }
  }
}

void printSerialMenu() {
  Serial.println("\n========================================================");
  Serial.println("  Project C.O.R.A. — Dual-Mode + AI Controller (v18.2)");
  Serial.printf ("  Active Target: %s | Device: %s | AP Pass: %s\n",
                 useCloudMode ? "ONLINE (Laravel Cloud)" : "LOCAL (LAN)",
                 deviceId, AP_PORTAL_PASS);
  Serial.println("========================================================");
  Serial.println("  [C] Toggle LOCAL (LAN) <-> ONLINE (Laravel Cloud) Mode");
  Serial.println("  [M] Toggle MANUAL / AUTO mode");
  Serial.println("  [P] Next LCD Page (1 -> 2 -> 3 -> 4 -> 5[AI] -> 1)");
  Serial.println("  [A] Sync C.O.R.A. AI Summary Now");
  Serial.println("  [1] Toggle R1: Water Pump");
  Serial.println("  [2] Toggle R4: Humidifier");
  Serial.println("  [3] Toggle R2: Exhaust Fans");
  Serial.println("  [4] Toggle R3: Grow Lights");
  Serial.println("  [5] Toggle Shade Mesh Servo");
  Serial.println("  [T HH:MM:SS] Set RTC time in 24h (e.g. T 14:30:00)");
  Serial.println("  [D YYYY-MM-DD] Set RTC date (e.g. D 2026-12-06)");
  Serial.println("  [0] Trigger Software E-Stop");
  Serial.println("  [R] Reset / Clear E-Stop Latch");
  Serial.println("  [W] Reset Wi-Fi & Portal Settings (Reopen 192.168.4.1)");
  Serial.println("========================================================\n");
}

void pollSerialCommands() {
  if (Serial.available() <= 0) return;
  char cmd = Serial.read();
  if (cmd == '\n' || cmd == '\r' || cmd == ' ') return;

  switch (cmd) {
    case 'a':
    case 'A':
      pollAiSummaryFromLaravel();
      break;
    case 'c':
    case 'C':
      toggleNetworkMode();
      break;
    case 't':
    case 'T': {
      int hh = Serial.parseInt();
      int mm = Serial.parseInt();
      int ss = Serial.parseInt();
      while (Serial.available() > 0) Serial.read();
      if (sensors.rtcValid && hh >= 0 && hh <= 23 && mm >= 0 && mm <= 59 && ss >= 0 && ss <= 59) {
        DateTime cur = rtc.now();
        rtc.adjust(DateTime(cur.year(), cur.month(), cur.day(), hh, mm, ss));
        sensors.now = rtc.now();
        char t12[10];
        formatTime12Hour(sensors.now, t12, sizeof(t12));
        updateLcd();
        Serial.printf("[RTC ] Time updated to %s (%02d:%02d:%02d)\n", t12, hh, mm, ss);
      } else {
        Serial.println("[RTC ] Invalid format. Send: T HH:MM:SS (24h, e.g., T 14:30:00)");
      }
      break;
    }
    case 'd':
    case 'D': {
      int yr = Serial.parseInt();
      int mo = Serial.parseInt();
      int dy = Serial.parseInt();
      while (Serial.available() > 0) Serial.read();
      if (sensors.rtcValid && yr >= 2024 && yr <= 2099 && mo >= 1 && mo <= 12 && dy >= 1 && dy <= 31) {
        DateTime cur = rtc.now();
        rtc.adjust(DateTime(yr, mo, dy, cur.hour(), cur.minute(), cur.second()));
        sensors.now = rtc.now();
        updateLcd();
        Serial.printf("[RTC ] Date updated to %04d-%02d-%02d\n", yr, mo, dy);
      } else {
        Serial.println("[RTC ] Invalid format. Send: D YYYY-MM-DD (e.g., D 2026-12-06)");
      }
      break;
    }
    case 'm':
    case 'M':
      if (!estopLatched) {
        manualMode = !manualMode;
        stateDirty = true;
        updateLcd();
        Serial.printf("[SERIAL] Mode -> %s\n", manualMode ? "MANUAL" : "AUTO");
      }
      break;
    case 'p':
    case 'P':
      lcdPage = (lcdPage % TOTAL_LCD_PAGES) + 1;
      updateLcd();
      Serial.printf("[SERIAL] LCD Page -> [%u/%u]\n", lcdPage, TOTAL_LCD_PAGES);
      break;
    case '1':
      manualMode = true;
      setRelay(0, !relayState[0], "SERIAL TEST");
      updateLcd();
      break;
    case '2':
      manualMode = true;
      setRelay(3, !relayState[3], "SERIAL TEST");
      updateLcd();
      break;
    case '3':
      manualMode = true;
      setRelay(1, !relayState[1], "SERIAL TEST (FANS ONLY)");
      updateLcd();
      break;
    case '4':
      manualMode = true;
      setRelay(2, !relayState[2], "SERIAL TEST");
      updateLcd();
      break;
    case '5': {
      manualMode = true;
      bool shouldClose = (meshState == MeshState::OPEN || meshState == MeshState::OPENING);
      startMeshMove(shouldClose, "SERIAL TEST (SERVO ONLY)");
      updateLcd();
      break;
    }
    case '0':
      estopLatched = true;
      manualMode   = true;
      lcdPage      = 1;
      forceAllSafeOff("SERIAL E-STOP");
      updateLcd();
      break;
    case 'r':
    case 'R':
      if (digitalRead(BTN_ESTOP) != ESTOP_TRIGGER_LEVEL) {
        estopLatched = false;
        manualMode   = true;
        stateDirty   = true;
        updateLcd();
        updateStatusRgb();
        Serial.println("[ESTOP] Latch cleared. System active in MANUAL mode.");
      } else {
        Serial.println("[ESTOP] Release GPIO40 E-Stop button first!");
      }
      break;
    case 'w':
    case 'W': {
      Serial.println("[WIFI] Clearing saved Wi-Fi & restarting into Project-CORA-Setup...");
      setRgbColor(RGB_LEVEL, 0, RGB_LEVEL);
      WiFiManager wm;
      wm.resetSettings();
      delay(300);
      ESP.restart();
      break;
    }
    default:
      printSerialMenu();
      break;
  }
}

bool hasSensorWarning() {
  unsigned long nowMs = millis();
  if (!isnan(sensors.tempC) && sensors.tempC >= TEMP_FAN_ON_C) return true;
  if (!isnan(sensors.humidityPct) && sensors.humidityPct >= HUMID_EXHAUST_ON_PCT) return true;
  if (!isnan(sensors.humidityPct) && sensors.humidityPct < HUMID_LOW_ON_PCT) return true;
  if (!isnan(sensors.soilPct) && sensors.soilPct < SOIL_DRY_TRIGGER_PCT) return true;
  if ((nowMs >= MQ135_WARMUP_LOCKOUT_MS && sensors.mq135Volts >= MQ135_FAN_ON_V) || mq135FanOverride) return true;
  if (isTankLowBlocked()) return true;
  if (isnan(sensors.tempC) || isnan(sensors.humidityPct) || !sensors.bh1750Valid || !sensors.rtcValid) return true;
  return false;
}

void updateStatusRgb() {
  if (estopLatched) {
    setRgbColor(RGB_LEVEL, 0, 0);                 // Solid Red: E-Stop Latched
  } else if (hasSensorWarning() || WiFi.status() != WL_CONNECTED) {
    setRgbColor(RGB_LEVEL, RGB_LEVEL / 2, 0);     // Solid Amber: Warning or Offline
  } else if (useCloudMode) {
    setRgbColor(0, RGB_LEVEL, RGB_LEVEL);         // Solid Cyan: ONLINE (Laravel Cloud)
  } else {
    setRgbColor(0, RGB_LEVEL, 0);                 // Solid Green: LOCAL (LAN)
  }
}

void getPage1StatusLine(char* outBuf, size_t bufLen) {
  unsigned long nowMs = millis();

  if (estopLatched) {
    snprintf(outBuf, bufLen, "!! ERR 000: ESTOP !!");
  } else if (!isnan(sensors.tempC) && sensors.tempC >= TEMP_FAN_ON_C) {
    snprintf(outBuf, bufLen, "WARN: ERR 001 HIGH T");
  } else if (!isnan(sensors.humidityPct) && sensors.humidityPct >= HUMID_EXHAUST_ON_PCT) {
    snprintf(outBuf, bufLen, "WARN: ERR 002 HIGH H");
  } else if (!isnan(sensors.humidityPct) && sensors.humidityPct < HUMID_LOW_ON_PCT) {
    snprintf(outBuf, bufLen, "WARN: ERR 003 LOW RH");
  } else if (!isnan(sensors.soilPct) && sensors.soilPct < SOIL_DRY_TRIGGER_PCT) {
    snprintf(outBuf, bufLen, "WARN: ERR 004 DRY SL");
  } else if ((nowMs >= MQ135_WARMUP_LOCKOUT_MS && sensors.mq135Volts >= MQ135_FAN_ON_V) || mq135FanOverride) {
    snprintf(outBuf, bufLen, "WARN: ERR 005 AIR MQ");
  } else if (isTankLowBlocked()) {
    snprintf(outBuf, bufLen, "WARN: ERR 006 LOW H2");
  } else if (isnan(sensors.tempC) || isnan(sensors.humidityPct) || !sensors.bh1750Valid || !sensors.rtcValid) {
    snprintf(outBuf, bufLen, "WARN: ERR 007 SENSOR");
  } else {
    snprintf(outBuf, bufLen, "Status: ALL OK      ");
  }
}

void updateLcd() {
  if (!lcdReady) return;
  char line[22];

  if (lcdPage == 1) {
    snprintf(line, sizeof(line), "Project Cora %s1/5",
             useCloudMode ? "[CLD]" : "[LOC]");
    lcdPrintRow(0, line);

    char time12[10] = " NO-RTC";
    if (sensors.rtcValid) {
      formatTime12Hour(sensors.now, time12, sizeof(time12));
    }
    const char* modeWord = estopLatched ? "E-STOP" : (manualMode ? "MANUAL" : "AUTO  ");
    snprintf(line, sizeof(line), "Mode: %s %s", modeWord, time12);
    lcdPrintRow(1, line);

    getPage1StatusLine(line, sizeof(line));
    lcdPrintRow(2, line);

    lcdPrintRow(3, lcdFooterBanner);

  } else if (lcdPage == 2) {
    snprintf(line, sizeof(line), "CLIMATE [%s] [2/5]",
             estopLatched ? "STOP" : (manualMode ? "MAN " : "AUTO"));
    lcdPrintRow(0, line);

    snprintf(line, sizeof(line), "Temp: %4.1fC (On:40C)",
             isnan(sensors.tempC) ? 0.0f : sensors.tempC);
    lcdPrintRow(1, line);

    snprintf(line, sizeof(line), "Humid: %2.0f%% (55-68%%) ",
             isnan(sensors.humidityPct) ? 0.0f : sensors.humidityPct);
    lcdPrintRow(2, line);

    bool isDay = true;
    if (sensors.rtcValid) {
      uint8_t hr = sensors.now.hour();
      isDay = (hr >= DAY_START_HOUR && hr < DAY_END_HOUR);
    }
    float luxVal = isnan(sensors.lux) ? 0.0f : constrain(sensors.lux, 0.0f, 9999.0f);
    snprintf(line, sizeof(line), "Light:%4.0f lx  [%s]", luxVal, isDay ? "DAY" : "NGT");
    lcdPrintRow(3, line);

  } else if (lcdPage == 3) {
    lcdPrintRow(0, "SOIL/H2O/AIR   [3/5]");

    snprintf(line, sizeof(line), "Soil: %2.0f%% (ADC:%4d)",
             isnan(sensors.soilPct) ? 0.0f : sensors.soilPct,
             sensors.soilRaw);
    lcdPrintRow(1, line);

    float watVal = isnan(sensors.waterDistCm) ? 0.0f : constrain(sensors.waterDistCm, 0.0f, 99.9f);
    snprintf(line, sizeof(line), "Tank Level: %4.1f cm ", watVal);
    lcdPrintRow(2, line);

    unsigned long nowMs = millis();
    if (nowMs < MQ135_WARMUP_LOCKOUT_MS) {
      unsigned long remSec = (MQ135_WARMUP_LOCKOUT_MS - nowMs) / 1000UL;
      snprintf(line, sizeof(line), "Air:%4.2fV (WRM%3lus)", sensors.mq135Volts, remSec);
    } else if (mq135FanOverride || sensors.mq135Volts >= MQ135_FAN_ON_V) {
      snprintf(line, sizeof(line), "Air:%4.2fV (ALARM!) ", sensors.mq135Volts);
    } else {
      snprintf(line, sizeof(line), "Air:%4.2fV (READY)  ", sensors.mq135Volts);
    }
    lcdPrintRow(3, line);

  } else if (lcdPage == 4) {
    lcdPrintRow(0, "ACTUATOR/SAFE  [4/5]");

    snprintf(line, sizeof(line), "Pump:%-3s   Fans:%-3s ",
             relayState[0] ? "ON" : "OFF",
             relayState[1] ? "ON" : "OFF");
    lcdPrintRow(1, line);

    snprintf(line, sizeof(line), "Light:%-3s  Humid:%-3s",
             relayState[2] ? "ON" : "OFF",
             relayState[3] ? "ON" : "OFF");
    lcdPrintRow(2, line);

    const char* mTxt = (meshState == MeshState::CLOSED)  ? "CLOSED " :
                       (meshState == MeshState::CLOSING) ? "CLOSING" :
                       (meshState == MeshState::OPENING) ? "OPENING" : "OPEN   ";
    snprintf(line, sizeof(line), "Mesh:%sESTOP:%s",
             mTxt,
             estopLatched ? "TRIP" : "OK  ");
    lcdPrintRow(3, line);

  } else {
    // Page 5/5: C.O.R.A. AI Summary
    lcdPrintRow(0, "C.O.R.A. AI    [5/5]");

    if (coraAi.envScore >= 0) {
      snprintf(line, sizeof(line), "Score:%3d%% %-9s", coraAi.envScore, coraAi.status);
    } else {
      snprintf(line, sizeof(line), "Score: --%% %-9s", coraAi.status);
    }
    lcdPrintRow(1, line);
    lcdPrintRow(2, coraAi.line1);
    lcdPrintRow(3, coraAi.line2);
  }
}

// ============================================================================
// 10. SETUP & MAIN LOOP
// ============================================================================
void setup() {
  initRelaysSafeState();
  setRgbColor(0, 0, RGB_LEVEL);

  Serial.begin(115200);
  delay(500);
  Serial.println("\n=== Project C.O.R.A. Dual-Mode + AI Controller v18.2 Booting ===");

  gpio_reset_pin(GPIO_NUM_39);
  gpio_reset_pin(GPIO_NUM_40);
  gpio_reset_pin(GPIO_NUM_42);

  for (uint8_t i = 0; i < 4; i++) pinMode(BTN_PINS[i], INPUT_PULLUP);
  pinMode(BTN_MESH, INPUT_PULLUP);
  pinMode(BTN_ESTOP, INPUT_PULLUP);
  pinMode(BTN_MODE, INPUT_PULLUP);
  pinMode(BTN_WIFI_RESET, INPUT_PULLUP);

  xTaskCreatePinnedToCore(
    buttonScannerTask,
    "BtnDebouncer",
    2048,
    nullptr,
    2,
    nullptr,
    0
  );

  analogReadResolution(12);
  analogSetPinAttenuation(PIN_SOIL_ADC, ADC_11db);
  analogSetPinAttenuation(PIN_MQ135_ADC, ADC_11db);

  pinMode(PIN_US_TRIG, OUTPUT);
  digitalWrite(PIN_US_TRIG, LOW);
  pinMode(PIN_US_ECHO, INPUT);

  meshServo.setPeriodHertz(50);
  meshServo.attach(PIN_MESH_SERVO, 500, 2500);
  meshServo.writeMicroseconds(SERVO_STOP_US);

  Wire.begin(PIN_I2C_SDA, PIN_I2C_SCL, 50000);
  Wire.setTimeOut(50);
  Wire1.begin(PIN_LCD_SDA, PIN_LCD_SCL, 50000);
  Wire1.setTimeOut(50);
  initLcdAuto();

  dht.begin();
  sensors.bh1750Valid = lightMeter.begin(BH1750::CONTINUOUS_HIGH_RES_MODE);
  sensors.rtcValid    = rtc.begin();
  if (sensors.rtcValid && (rtc.lostPower() || FORCE_RTC_COMPILE_SYNC)) {
    rtc.adjust(DateTime(F(__DATE__), F(__TIME__)));
    Serial.println("[RTC ] DS3231 synced to compile timestamp.");
  }

  if (digitalRead(BTN_ESTOP) == ESTOP_TRIGGER_LEVEL) {
    estopLatched = true;
    forceAllSafeOff("BOOT NO E-STOP PRESSED ON GPIO40");
  }

  updateSensors();
  runBootSelfCheck();
  lcdPage = 1;
  updateLcd();
  printSerialMenu();

  initWifiAndReverb();
  pollAiSummaryFromLaravel();
}

void loop() {
  webSocket.loop();
  checkEmergencyStop();
  checkWifiResetButton();
  processButtonEvents();

  unsigned long nowMs = millis();

  if (nowMs - lastPollMs >= COMMAND_POLL_MS) {
    lastPollMs = nowMs;
    pollAndAckCommands();
    processButtonEvents();
  }

  if (nowMs - lastAiPollMs >= AI_SUMMARY_POLL_MS) {
    lastAiPollMs = nowMs;
    pollAiSummaryFromLaravel();
  }

  if (stateDirty) {
    stateDirty = false;
    if (wsSubscribed) sendTelemetryOverWs("client-state");
    postTelemetryToLaravel();
    lastTelemetryMs = nowMs;
    processButtonEvents();
  }

  if (estopLatched) {
    pollSerialCommands();
    return;
  }

  enforceSafetyWatchdogs();
  updateMeshServo();
  pollSerialCommands();

  static unsigned long lastCycleMs = 0;
  if (nowMs - lastCycleMs >= 2000UL) {
    lastCycleMs = nowMs;
    updateSensors();
    runAutomation();
    updateLcd();
    updateStatusRgb();

    char time12[10] = "--:--";
    if (sensors.rtcValid) formatTime12Hour(sensors.now, time12, sizeof(time12));

    Serial.printf("[STAT][%s][P%u][%s][%s][WS:%d] T:%.1fC H:%.0f%% Soil:%d(%.0f%%) Lx:%.0f W:%.1fcm Gas:%d(%.2fV)%s | P:%d F:%d L:%d H:%d M:%d | AI:%d%%\n",
                  useCloudMode ? "CLD" : "LOC",
                  lcdPage,
                  manualMode ? "MAN " : "AUTO",
                  time12,
                  wsSubscribed ? 1 : 0,
                  sensors.tempC, sensors.humidityPct,
                  sensors.soilRaw, sensors.soilPct,
                  sensors.lux, sensors.waterDistCm,
                  sensors.mq135Raw, sensors.mq135Volts,
                  mq135FanOverride ? "(AIR-OVRD)" : "",
                  relayState[0], relayState[1], relayState[2], relayState[3],
                  (int)meshState, coraAi.envScore);
  }

  if (nowMs - lastTelemetryMs >= TELEMETRY_INTERVAL_MS) {
    lastTelemetryMs = nowMs;
    sendTelemetryOverWs("client-telemetry");
    postTelemetryToLaravel();
  }
}