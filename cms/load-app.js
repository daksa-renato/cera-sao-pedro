export async function loadApp(loader, timeoutMs = 30000) {
  let timer;
  try {
    return await Promise.race([
      Promise.resolve().then(loader),
      new Promise((_, reject) => {
        timer = setTimeout(() => reject(new Error('A abertura do site demorou mais que o esperado.')), timeoutMs);
      }),
    ]);
  } finally {
    clearTimeout(timer);
  }
}
