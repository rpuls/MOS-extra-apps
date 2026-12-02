// Replaces the image's /healthcheck.js, which reads /data/settings.js; this package keeps its settings in the image.
require('http')
  .get('http://127.0.0.1:1880/', (res) => process.exit(res.statusCode === 200 ? 0 : 1))
  .on('error', () => process.exit(1));
