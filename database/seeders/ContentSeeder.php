<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Faq;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->articles();
        $this->faqs();
        $this->sampleTestimonial();
    }

    private function articles(): void
    {
        $articles = [
            [
                'slug' => 'nora-farm-coconut-coir-lettuce-setup',
                'title' => "How Nora's Farm grows lettuce in coconut coir cups",
                'category' => 'Client story',
                'summary' => "A look at the single greenhouse in Barangay Bubuyan, Mataasnakahoy, Batangas that Project C.O.R.A. was built for.",
                'minutes' => 4,
                'image' => null,
                'alt' => null,
                'body' => <<<'MD'
Nora's Farm is a small, family-operated farm run by **Ms. Nora Babadilla and her husband** in Barangay Bubuyan, Mataasnakahoy, Batangas. It has a single greenhouse where lettuce (*Lactuca sativa*) and basil are grown.

**Coconut coir/peat, not hydroponics.** Each plant sits in its own container cup filled with coconut coir/peat. The coir holds water and lets air reach the roots, but it also means the farm does not circulate nutrient water: moisture has to be judged cup by cup, and a wet, shaded greenhouse can let fungus build up in the coir.

**Grid power and timer irrigation.** The greenhouse runs on the electrical grid, not solar. Water comes from a storage tank through a pump and a hose loop, switched by a basic timer. A timer cannot tell whether the soil is already wet or whether the tank is nearly empty.

**Shade.** An overhead retractable mesh cover is drawn over the crop in strong sun.

**The problems.** Daytime heat causes bolting, tipburn and loose, puffy heads, and hot water sitting in the hoses can damage roots. Rainy seasons that last nearly two months have led to fungal outbreaks that forced a full soil clean-up and cost up to two months of production. With one greenhouse and no one watching between visits, a single bad afternoon can threaten the whole harvest.

Project C.O.R.A. adds sensors, rules and alerts on top of this setup rather than replacing it. Observe. Automate. Grow.
MD,
            ],
            [
                'slug' => 'why-misting-and-mesh-protect-lettuce',
                'title' => 'Why misting and a retractable mesh protect lettuce from heat and rain',
                'category' => 'Greenhouse farming',
                'summary' => 'Shade and evaporative cooling for hot days, and light, airflow and restraint for wet ones.',
                'minutes' => 4,
                'image' => null,
                'alt' => null,
                'body' => <<<'MD'
Lettuce is a cool-season crop grown in a hot, wet climate. Two pieces of equipment in Project C.O.R.A. do most of the work of bridging that gap.

**The retractable mesh cover (servo-driven).** In intense sun the cover closes and cuts the light and radiant heat reaching the leaves. That reduces bolting and tipburn. When conditions are comfortable again it opens, so the crop still gets the light it needs.

**The misting humidifier.** Fine mist evaporates in hot air and takes heat with it, which gives *evaporative cooling*. It also lifts low humidity. The default **Time of ON is 180 seconds** per cycle, adjustable by the Owner. A **1 °C temperature and 5 % humidity hysteresis**, plus a **60-second minimum relay hold**, stop it from switching on and off at the boundary.

**On rainy days the logic reverses.** Long cloudy and rainy spells are when fungus spreads in damp coconut coir. The system watches humidity and soil moisture together, keeps the three ventilation fans (two intake, one exhaust) moving air, and uses the blue and white LED grow lights to make up for missing sunshine. It does not add mist to air that is already humid.

**Why not just one of them?** Shade without airflow traps heat. Mist without ventilation raises humidity. Used together, with sensors watching the result, they protect the crop from both extremes.
MD,
            ],
            [
                'slug' => 'how-the-45-second-offline-fail-safe-works',
                'title' => 'How the 45-second offline fail-safe works',
                'category' => 'The system',
                'summary' => 'What the greenhouse does by itself when Wi-Fi or the farm server goes quiet.',
                'minutes' => 3,
                'image' => null,
                'alt' => null,
                'body' => <<<'MD'
The ESP32-S3 controller reports to the website every **20 seconds** and checks for dashboard commands every **15 seconds**. Both calls tell it the website is reachable.

If neither succeeds for **45 seconds**, the controller stops waiting and enters its **offline fail-safe**:

- the **water pump** turns OFF, so it cannot over-water or run dry unsupervised,
- the **misting humidifier** turns OFF, so humidity cannot climb unchecked,
- the **exhaust fan** turns ON, so heat does not build up in the greenhouse,
- the **LED grow lights** follow a fixed schedule from the on-board **DS3231 RTC**, which keeps time without Wi-Fi.

When contact returns, the controller goes back to normal control and the dashboard catches up.

On the website side, the same 45 seconds applies: the dashboard shows the controller as offline, and the Alert Service texts the Farm Owner about the silent controller.

The fail-safe is deliberately simple. It prefers a safe, predictable state over trying to make clever decisions without data.
MD,
            ],
            [
                'slug' => 'owner-only-sms-alerts-and-throttling',
                'title' => 'Owner-only SMS alerts and how they are throttled',
                'category' => 'Alerts',
                'summary' => 'Who gets a text, when, and why you will not be flooded with messages.',
                'minutes' => 3,
                'image' => null,
                'alt' => null,
                'body' => <<<'MD'
Project C.O.R.A. sends SMS through the **Semaphore** gateway to **one person: the Farm Owner, Ms. Nora Babadilla**. Farm Staff see alerts on the dashboard and can acknowledge them, but they do not receive texts.

**When a text is sent.** The Alert Service checks every reading against the Owner's target ranges. A critical breach, or a controller that has been silent for 45 seconds, opens an alert, and the first SMS goes out within 1 minute.

**How repeats are throttled.** While the problem continues, the same message repeats, but by default only **5 times per issue, 5 minutes apart**. The Owner can change both the repeat limit and the interval. When the reading recovers, the alert closes and the texts stop.

**Privacy.** The mobile number is used only for these alerts, and the message log stores it masked, never in full.

Throttling matters because a farmer who is flooded with identical texts starts ignoring them. A few well-spaced messages are more likely to be read.
MD,
            ],
            [
                'slug' => 'what-sdg-2-asks-of-small-farms',
                'title' => 'What SDG 2 asks of small farms',
                'category' => 'SDG 2',
                'summary' => 'Zero Hunger is more than food aid. It asks farms to grow more, grow it sustainably, and keep growing through bad seasons.',
                'minutes' => 3,
                'image' => 'img/articles/sdg2-three-asks.svg',
                'alt' => 'Diagram of three asks of Sustainable Development Goal 2: access to food all year round, higher productivity and income for small producers, and resilient farming practices.',
                'body' => <<<'MD'
Sustainable Development Goal 2, **Zero Hunger**, aims to end hunger, achieve food security and improved nutrition, and promote sustainable agriculture. For a small farm, three of its targets matter most.

**Food all year round (target 2.1).** The goal is safe, nutritious and sufficient food for everyone, in every season. A greenhouse helps because it softens the weather: wind, heavy rain and some heat can be managed instead of simply endured.

**Productivity and income for small producers (target 2.3).** Small-scale food producers are meant to grow more and earn more. Doing more with the same space and water, rather than clearing more land, is one route there.

**Resilient, sustainable practices (target 2.4).** Farms are asked to adapt to a changing climate and protect the land and water they depend on. Measuring first and acting second, for example watering only when the soil is actually dry, wastes less.

Project C.O.R.A. (Crop Observation & Responsive Automation) is a small, concrete answer to those targets. Built for Ms. Nora Babadilla's greenhouse at Nora's Farm in Barangay Bubuyan, Mataasnakahoy, Batangas, it watches a lettuce crop around the clock and helps the grower respond early. Observe. Automate. Grow.

Read the goal in the United Nations' own words at [sdgs.un.org/goals/goal2](https://sdgs.un.org/goals/goal2).
MD,
            ],
            [
                'slug' => 'why-lettuce-suits-a-small-greenhouse',
                'title' => 'Why lettuce suits a small greenhouse',
                'category' => 'Greenhouse farming',
                'summary' => 'A quick, shallow-rooted leafy crop that dislikes heat is a good match for a space you can monitor closely.',
                'minutes' => 3,
                'image' => null,
                'alt' => null,
                'body' => <<<'MD'
Lettuce is a leafy crop with shallow roots and a short growing cycle. That makes it forgiving to start with and quick to repay care.

**It likes steady moisture.** Because the roots stay near the surface, lettuce feels dry soil quickly. Uneven watering shows up in the leaves, so a soil-moisture sensor pays for itself fast.

**It dislikes heat.** Lettuce is a cool-season crop. In hot spells it can *bolt*: it sends up a flower stalk and the leaves turn bitter. Shade, airflow and a warning before the greenhouse gets too hot are all useful here.

**It is compact.** Individual cups of coconut coir/peat fit in a small structure, so one sensor set can describe the whole crop.

None of this means lettuce is easy to grow well. It means that the conditions that matter, soil moisture, air temperature, humidity and light, are few enough to measure with a handful of inexpensive sensors. That is exactly what this system does.
MD,
            ],
            [
                'slug' => 'water-by-evidence-not-by-habit',
                'title' => 'Water by evidence, not by habit',
                'category' => 'Irrigation',
                'summary' => 'A soil-moisture sensor turns "I think it is dry" into a number you can act on.',
                'minutes' => 3,
                'image' => 'img/articles/soil-calibration.svg',
                'alt' => 'Line showing a soil-moisture sensor reading in air at the high end, in dry soil near the high end, and in water at the low end, with the target band marked between wet and dry.',
                'body' => <<<'MD'
Watering on a fixed schedule ignores the weather. Too little stresses the plants; too much wastes water and can drown roots.

The greenhouse uses a **capacitive soil-moisture sensor**. Unlike cheap resistive probes, it does not pass current through exposed metal in the soil, so it tends to last longer. It reports a raw number from the controller's analogue input. On this type of sensor a *higher* number means *drier* soil.

**Calibrate before you trust it.** Record the raw reading with the sensor in air, in dry soil, and in a glass of water. Your own soil and sensor decide where the "too dry" line belongs, which is why the dashboard marks the soil range as not yet calibrated until you set it.

**What the system does with it.** If the coconut coir stays dry for 5 seconds, the pump runs for the **Time of ON** the Owner has set, which defaults to up to 120 seconds (2 minutes) per cycle. Then it waits 30 minutes before it will water automatically again, giving the water time to spread and the sensor time to respond. If the tank is low, the pump is blocked.

Short, spaced watering with feedback beats a long soak on a timer.
MD,
            ],
            [
                'slug' => 'heat-humidity-and-airflow',
                'title' => 'Heat, humidity and airflow inside a greenhouse',
                'category' => 'Greenhouse farming',
                'summary' => 'A greenhouse traps heat and moisture. Fans, shade and misting have to be used together, not one at a time.',
                'minutes' => 4,
                'image' => 'img/articles/climate-loop.svg',
                'alt' => 'Diagram of the climate loop: high temperature closes the retractable mesh cover and starts the misting humidifier, while an air-quality spike starts the three ventilation fans.',
                'body' => <<<'MD'
The glass or plastic that keeps rain out also keeps warm, humid air in. Without ventilation a small greenhouse can become much hotter than the air outside.

**Airflow.** Two intake fans bring fresh air in and one exhaust fan moves air out. Moving air replaces hot, stale air and helps leaves dry. Still, humid air is the kind in which fungal diseases tend to spread.

**Shade.** A servo-driven retractable mesh cover can be closed to cut incoming sunlight when it gets too warm.

**Misting and humidity.** Misting hot, dry air can make a greenhouse feel less harsh, and evaporation takes some heat with it. But it also raises humidity, which is why the dashboard watches humidity as well as temperature.

**What this system does.** When the air temperature reaches **30 °C or above**, the controller closes the mesh cover and turns the misting humidifier on automatically, for up to the Time of ON the Owner has set (180 seconds by default). The dashboard shows a "temperature high" alert until it falls below 30 °C. The fans start on their own if the air-quality sensor spikes, and any piece of equipment can be overridden by hand from the dashboard.

The thresholds are starting points. Watch your crop and adjust them.
MD,
            ],
            [
                'slug' => 'how-cora-senses-decides-and-acts',
                'title' => 'How Project C.O.R.A. senses, decides and acts',
                'category' => 'The system',
                'summary' => 'An ESP32-S3 reads the sensors, applies simple rules, and switches the equipment. This website is the window onto that loop.',
                'minutes' => 4,
                'image' => null,
                'alt' => null,
                'body' => <<<'MD'
Project C.O.R.A. is a closed loop with three steps.

**Sense.** An ESP32-S3 controller reads:

- air temperature and humidity (DHT22),
- soil moisture (capacitive sensor),
- light level in lux (MAX44009),
- water-tank level (HC-SR04P ultrasonic sensor),
- general air-quality change (MQ-135),
- the date and time (DS3231 clock).

**Decide.** The controller applies its rules: water when the coconut coir stays dry (for the Owner-set Time of ON, up to 120 seconds by default), switch the grow lights on in darkness, start the fans when air quality changes, close the mesh cover and start misting in heat. These rules run on the controller itself, so the greenhouse keeps working even when the website or the Wi-Fi is down.

**Act.** Relays switch a water pump, a misting humidifier, LED grow lights and three 12 V ventilation fans (2 intake, 1 exhaust). A small servo moves the retractable mesh cover. A 20×4 LCD and seven push buttons give you the same information and control on site.

**Report.** The controller sends its readings to this website regularly. The dashboard shows them live, draws the history, raises alerts, and lets approved staff override equipment. The Farm Owner also receives SMS alerts, up to a limit the Owner sets (default 5 per problem). Overrides travel back to the controller on its next check-in.
MD,
            ],
            [
                'slug' => 'reading-an-mq-135-what-it-can-and-cannot-tell-you',
                'title' => 'Reading an MQ-135: what it can and cannot tell you',
                'category' => 'Sensors',
                'summary' => 'The air-quality sensor is useful for spotting change. It is not a CO₂ meter.',
                'minutes' => 3,
                'image' => null,
                'alt' => null,
                'body' => <<<'MD'
The MQ-135 is a low-cost gas sensor. It has a small heater inside and reports an analogue voltage that shifts when the mix of gases around it changes.

**It detects change, not an exact gas.** Several gases affect the same reading, so the number cannot be turned into a trustworthy CO₂ value. In this project it is used as a general "something changed in the air" signal.

**It needs warm-up.** Like other sensors of its type, it takes time after power-on before the reading settles. Do not judge the first minutes.

**It needs a baseline.** A raw reading means little by itself. Note what it reads in clean, ordinary conditions in your greenhouse and set the alert limit above that.

**It must be wired safely.** The sensor is powered from 5 V, so its output can be higher than the ESP32-S3's 3.3 V pins tolerate. A resistor divider (10 kΩ and 20 kΩ) scales the signal down before it reaches the controller.

When the reading spikes, the controller shows a warning on the LCD and starts the three ventilation fans. When it returns near normal, the automatic fan request ends.
MD,
            ],
            [
                'slug' => 'never-run-dry-tank-level-monitoring',
                'title' => 'Never run dry: monitoring the water tank',
                'category' => 'Irrigation',
                'summary' => 'A pump that runs without water can be damaged. An ultrasonic sensor above the tank keeps watch.',
                'minutes' => 2,
                'image' => null,
                'alt' => null,
                'body' => <<<'MD'
A submersible pump is cooled and lubricated by the water around it. Running it without water is a quick way to ruin it.

An **HC-SR04P ultrasonic sensor** is mounted above the tank. It sends a pulse, listens for the echo from the water surface, and works out the distance. **A larger distance means a lower water level.**

When the distance passes the limit, three things happen: the LCD shows "WARNING: TANK LOW", the dashboard raises a critical alert, and the pump is blocked, whether the request comes from the automatic rule, the push button or the website.

**Set the limit yourself.** The starting value is only a guess. Measure the distance when the tank is at the lowest level you consider safe, and enter that number in the target ranges.

Keep water, misting, hose connections and exposed electrical terminals well apart.
MD,
            ],
        ];

        foreach ($articles as $i => $a) {
            Article::updateOrCreate(['slug' => $a['slug']], [
                'title' => $a['title'],
                'category' => $a['category'],
                'summary' => $a['summary'],
                'body' => $a['body'],
                'image' => $a['image'],
                'image_alt' => $a['alt'],
                'reading_minutes' => $a['minutes'],
                'is_published' => true,
                'published_at' => now()->subDays(count($articles) - $i),
            ]);
        }
    }

    private function faqs(): void
    {
        $faqs = [
            ['What is Nora\'s Farm and how does it grow lettuce?',
                'Nora\'s Farm is a small, family-operated single-greenhouse farm run by Ms. Nora Babadilla and her husband in Barangay Bubuyan, Mataasnakahoy, Batangas. It grows lettuce and basil in individual container cups filled with coconut coir/peat (not hydroponic), on grid power, with a timer-based irrigation loop and a retractable shade mesh.'],
            ['Why use misting and a retractable mesh for lettuce?',
                'Lettuce is a cool-season crop. In heat the mesh cover closes to shade it and the misting humidifier gives evaporative cooling (default Time of ON 180 seconds), which helps prevent bolting and tipburn. In long rainy spells the system leans on ventilation and grow lights instead, because damp coconut coir invites fungus and extra mist would only raise humidity.'],
            ['How does the 45-second offline fail-safe work?',
                'The controller reports every 20 seconds and polls every 15 seconds. If Wi-Fi or the server cannot be reached for 45 seconds, it turns the water pump and misting humidifier OFF, turns the exhaust fan ON to prevent heat build-up, and runs the LED grow lights on the fixed DS3231 RTC schedule. It returns to normal control when contact comes back.'],
            ['Who receives SMS alerts, and how often?',
                'Only the Farm Owner, Ms. Nora Babadilla, through Semaphore. A critical breach or a silent controller triggers the first text within 1 minute. While the problem continues the text repeats up to 5 times per issue by default, 5 minutes apart. The Owner can adjust both the repeat limit and the interval. Farm Staff do not receive SMS.'],
            ['Which classes built Project C.O.R.A.?',
                'It is a four-subject collaboration by BSIT-NT-3101 Group 7 at Batangas State University – The National Engineering University (Lipa Campus): NTT 402 Internet of Things (Rancel Q. Dela Cruz), IT 314 Web Systems and Technologies (Bryan Emmanuel B. Paz), IT 312 Systems Integration and Architecture (Alexis Joyce L. Aban) and IT 313 System Analysis and Design (Allainer C. Reyes). The three members are Andrei G. Gutierrez, Rowland R. Dimaculangan and Junh Cevastian M. Fesarit.'],
            ['What happens if the power is off?',
                'If the greenhouse loses grid power, everything it controls stops, because the pump, fans, humidifier, grow lights and mesh-cover servo are all powered from the farm\'s grid-connected supply. The clock module keeps the correct time if its backup battery is installed. After 45 seconds without contact from the controller, this website shows it as offline, and if only the network is down the controller runs its offline fail-safe (pump and misting off, exhaust fan on, grow lights on the RTC schedule). Readings and history that were already saved are not lost. The farm server PC is protected by an uninterruptible power supply (UPS).'],
            ['How will I be told about a problem?',
                'Alerts appear on the dashboard as soon as a reading leaves its target range, and the greenhouse LCD shows the same warning. SMS alerts go to the Farm Owner only, not to Farm Staff. The Owner gets a text message for a new alert, then repeats while the problem continues, at most 5 times per problem by default (the Owner can change this on the Target ranges page) with a gap of 5 minutes between messages (the interval can also be adjusted). The mobile number is used only for these alerts.'],
            ['How does automatic watering work?',
                'If the coconut coir stays dry for 5 seconds, the pump runs for its Time of ON, which the Owner can adjust and which defaults to up to 120 seconds (2 minutes) per cycle. After an automatic watering the system waits 30 minutes before it will water automatically again. If the water tank is low, the pump is blocked.'],
            ['What does the emergency stop do?',
                'It stops the pump, fans, humidifier and grow lights and closes the retractable mesh cover. On the greenhouse, press the emergency button once to stop and hold it for about 2 seconds to unlock. On this website, any approved staff member can send a stop, and only an Owner/Admin can unlock it. It is a software stop, not a hardware power cut-off.'],
            ['Is the air-quality sensor a CO₂ sensor?',
                'No. The MQ-135 shows general changes in air quality or gas concentration. A spike starts the fans and raises a warning, but the number is not a precise CO₂ measurement.'],
            ['Who can control the equipment from the website?',
                'Approved Farm Staff and Owner/Admins can view live readings, override equipment and acknowledge alerts. Only an Owner/Admin can change target ranges, unlock the emergency stop, approve new accounts and see site analytics and logs. New accounts wait for approval before they can open the dashboard.'],
            ['Why do I need to verify my email address?',
                'Verification confirms that the address is yours. It is required before you can comment on articles, like them, send a testimonial or open the dashboard.'],
            ['How is my information protected?',
                'Passwords are stored as one-way hashes, forms are protected against cross-site request forgery, and all input is validated. Page-view analytics keep a scrambled form of your connection address, never the address itself. In the classroom demo the site uses a self-signed HTTPS certificate, so your browser shows a warning that you can accept for this site.'],
            ['Can I grow something other than lettuce?',
                'The hardware works for other crops, and target ranges can be edited on the dashboard. The article content and the starting values are written for lettuce.'],
        ];

        foreach ($faqs as $i => [$question, $answer]) {
            Faq::updateOrCreate(['question' => $question], ['answer' => $answer, 'sort_order' => $i + 1, 'is_published' => true]);
        }
    }

    /** One clearly labelled placeholder so the page is never empty. No invented quotes. */
    private function sampleTestimonial(): void
    {
        $t = Testimonial::firstOrNew(['is_sample' => true]);
        $t->name = 'Sample card';
        $t->role_title = 'Placeholder, not a real person';
        $t->body = 'Real quotes from greenhouse users will appear here once they agree to share them.';
        $t->is_sample = true;
        $t->consent_given = false;
        $t->status = 'approved';
        $t->save();
    }
}
