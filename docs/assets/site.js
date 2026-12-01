const theme = document.querySelector('#theme');
const root = document.documentElement;

function updateThemeLabel() {
  const dark = root.dataset.theme === 'dark';
  theme.textContent = dark ? '☀ Light mode' : '☾ Dark mode';
  theme.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
}

theme.addEventListener('click', () => {
  root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
  try {
    localStorage.setItem('tra-vfd-theme', root.dataset.theme);
  } catch {
    // The style still applies for this page when browser storage is disabled.
  }
  updateThemeLabel();
});
updateThemeLabel();
theme.hidden = false;

for (const snippet of document.querySelectorAll('details[data-source]')) {
  const link = snippet.querySelector('a');
  const controls = document.createElement('div');
  controls.className = 'snippet-tools';
  link.before(controls);
  controls.append(link);

  async function loadExample() {
    if (!snippet.open) return;
    snippet.removeEventListener('toggle', loadExample);
    try {
      const response = await fetch(snippet.dataset.source);
      if (!response.ok) throw new Error('Failed to load example');
      const source = await response.text();
      const pre = document.createElement('pre');
      const code = document.createElement('code');
      pre.tabIndex = 0;
      code.textContent = source;
      pre.append(code);
      snippet.append(pre);
      if (!navigator.clipboard) return;
      const copy = document.createElement('button');
      copy.className = 'copy';
      copy.type = 'button';
      copy.textContent = 'Copy code';
      const status = document.createElement('span');
      status.setAttribute('role', 'status');
      copy.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(source);
          status.textContent = 'Copied.';
        } catch {
          status.textContent = 'Select and copy the code from the panel.';
        }
      });
      controls.append(copy, status);
    } catch {
      const status = document.createElement('p');
      status.textContent = 'The code preview could not load. Use the download link to view the file.';
      snippet.append(status);
    }
  }

  snippet.addEventListener('toggle', loadExample);
  loadExample();
}

const sections = [...document.querySelectorAll('.content > section')];
function highlightSection() {
  const current = sections.findLast(section => section.getBoundingClientRect().top <= 145);
  for (const link of document.querySelectorAll('.sidebar a')) {
    if (current && link.hash === '#' + current.id) {
      link.setAttribute('aria-current', 'location');
    } else {
      link.removeAttribute('aria-current');
    }
  }
}
window.addEventListener('scroll', highlightSection, { passive: true });
highlightSection();
