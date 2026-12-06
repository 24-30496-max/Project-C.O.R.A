(function () {
  'use strict';
  var key = document.querySelector('meta[name="reverb-key"]');
  var host = document.querySelector('meta[name="reverb-host"]');
  var port = document.querySelector('meta[name="reverb-port"]');
  var scheme = document.querySelector('meta[name="reverb-scheme"]');
  if (!key || !host || !window.Echo || !window.Pusher) { return; }
  var EchoConstructor = window.Echo.default || window.Echo;
  window.Echo = new EchoConstructor({
    broadcaster: 'reverb',
    key: key.content,
    wsHost: host.content,
    wsPort: port ? Number(port.content) : 8080,
    wssPort: port ? Number(port.content) : 8080,
    forceTLS: scheme && scheme.content === 'https',
    enabledTransports: ['ws', 'wss']
  });
})();
