import process from 'node:process';

export function openConsumerBrowser(chromium, launchOptions = {}) {
  const endpoint = process.env.PW_TEST_CONNECT_WS_ENDPOINT;
  if (!endpoint) return chromium.launch(launchOptions);

  return chromium.connect(endpoint, {
    headers: process.env.PW_TEST_CONNECT_HEADERS
      ? JSON.parse(process.env.PW_TEST_CONNECT_HEADERS)
      : undefined,
    exposeNetwork: process.env.PW_TEST_CONNECT_EXPOSE_NETWORK,
  });
}
