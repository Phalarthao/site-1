const translations = {
  en: {
    brandTag: 'Small web studio',
    headline: "Hello! We're a small web studio based in Romania.",
    valueProp:
      'We help local businesses embrace technology with simple, modern websites - made to help you stand out and get found online.',
    ctaTitle: "Let's build your first online presence.",
    ctaBody: 'Clean design, fast load times, and a site you can update with confidence.',
    feature1Title: 'Local & friendly',
    feature1Body: 'We speak your language and understand small business needs.',
    feature2Title: 'Modern & reliable',
    feature2Body: 'Responsive sites that look great on phones, tablets, and desktops.',
    feature3Title: 'Simple & clear',
    feature3Body: 'Clear, direct, and built to work.',
    contactTitle: 'Contact',
    contactLead: 'Choose your preferred channel.',
    emailLabel: 'Email',
    discordLabel: 'Discord',
    copy: 'Copy',
    sendEmail: 'Send Email',
    viewProfile: 'View Profile',
    copied: 'Copied!',
    themeLight: 'Light',
    themeDark: 'Dark',
    themeToggle: 'Toggle color mode'
  },
  ro: {
    brandTag: 'Studio web mic',
    headline: 'Salut! Suntem un studio web mic din Romania.',
    valueProp:
      'Ajutam afacerile locale sa adopte tehnologia prin site-uri simple si moderne - create sa iesiti in evidenta si sa fiti gasiti online.',
    ctaTitle: 'Hai sa construim prima ta prezenta online.',
    ctaBody: 'Design curat, incarcare rapida si un site pe care il poti actualiza usor.',
    feature1Title: 'Local si prietenos',
    feature1Body: 'Vorbim pe intelesul tau si stim ce au nevoie afacerile mici.',
    feature2Title: 'Modern si sigur',
    feature2Body: 'Site-uri responsive care arata bine pe telefon, tableta si desktop.',
    feature3Title: 'Simplu si clar',
    feature3Body: 'Clar, direct si facut sa functioneze.',
    contactTitle: 'Contact',
    contactLead: 'Alege canalul preferat.',
    emailLabel: 'Email',
    discordLabel: 'Discord',
    copy: 'Copiaza',
    sendEmail: 'Trimite email',
    viewProfile: 'Vezi profilul',
    copied: 'Copiat!',
    themeLight: 'Luminos',
    themeDark: 'Intunecat',
    themeToggle: 'Comuta modul de culoare'
  }
};

const languageButtons = document.querySelectorAll('[data-lang-btn]');
const i18nElements = document.querySelectorAll('[data-i18n]');
const themeToggle = document.getElementById('themeToggle');
const themeLabel = themeToggle.querySelector('.theme-label');
const themeIcon = themeToggle.querySelector('i');
const body = document.body;

const state = {
  lang: localStorage.getItem('lang') || 'en',
  theme: localStorage.getItem('theme') || 'light'
};

if (!translations[state.lang]) {
  state.lang = 'en';
}

function applyLanguage(lang) {
  const normalizedLang = translations[lang] ? lang : 'en';
  const langData = translations[normalizedLang];
  state.lang = normalizedLang;
  document.documentElement.lang = normalizedLang;
  localStorage.setItem('lang', normalizedLang);

  i18nElements.forEach((element) => {
    const key = element.dataset.i18n;
    if (langData[key]) {
      element.textContent = langData[key];
    }
  });

  languageButtons.forEach((btn) => {
    btn.classList.toggle('active', btn.dataset.langBtn === normalizedLang);
  });

  applyTheme(state.theme, true);
}

function applyTheme(theme, skipStorage) {
  state.theme = theme;
  body.setAttribute('data-theme', theme);
  if (!skipStorage) {
    localStorage.setItem('theme', theme);
  }

  const langData = translations[state.lang] || translations.en;
  const labelKey = theme === 'dark' ? 'themeDark' : 'themeLight';
  themeLabel.textContent = langData[labelKey];
  themeToggle.setAttribute('aria-label', langData.themeToggle);
  themeIcon.className = theme === 'dark' ? 'fa-solid fa-moon' : 'fa-solid fa-sun';
}

languageButtons.forEach((button) => {
  button.addEventListener('click', () => applyLanguage(button.dataset.langBtn));
});

themeToggle.addEventListener('click', () => {
  const next = state.theme === 'dark' ? 'light' : 'dark';
  body.classList.remove('theme-animate');
  themeToggle.classList.remove('animate');
  void themeToggle.offsetWidth;
  body.classList.add('theme-animate');
  themeToggle.classList.add('animate');
  applyTheme(next);
  window.setTimeout(() => {
    body.classList.remove('theme-animate');
    themeToggle.classList.remove('animate');
  }, 450);
});

applyTheme(state.theme, true);
applyLanguage(state.lang);

const cards = document.querySelectorAll('.contact-card');
const contactGrid = document.querySelector('.contact-grid');

function toggleCard(card) {
  const isActive = card.classList.contains('active');
  cards.forEach((item) => {
    item.classList.remove('active');
    item.setAttribute('aria-expanded', 'false');
    item.querySelector('.card-actions').setAttribute('aria-hidden', 'true');
  });

  if (!isActive) {
    card.classList.add('active');
    card.setAttribute('aria-expanded', 'true');
    card.querySelector('.card-actions').setAttribute('aria-hidden', 'false');
  }
}

if (contactGrid) {
  contactGrid.addEventListener('click', (event) => {
    const card = event.target.closest('.contact-card');
    if (!card) {
      return;
    }
    if (event.target.closest('.card-actions')) {
      return;
    }
    toggleCard(card);
  });

  contactGrid.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' && event.key !== ' ') {
      return;
    }
    const card = event.target.closest('.contact-card');
    if (!card) {
      return;
    }
    event.preventDefault();
    toggleCard(card);
  });
}

function copyToClipboard(text) {
  if (navigator.clipboard && window.isSecureContext) {
    return navigator.clipboard.writeText(text);
  }

  return new Promise((resolve, reject) => {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'absolute';
    textarea.style.left = '-9999px';
    document.body.appendChild(textarea);
    textarea.select();

    const success = document.execCommand('copy');
    document.body.removeChild(textarea);

    if (success) {
      resolve();
    } else {
      reject(new Error('Copy failed'));
    }
  });
}

function handleCopy(button, text) {
  const label = button.querySelector('span');
  const original = label.textContent;
  const langData = translations[state.lang] || translations.en;

  copyToClipboard(text)
    .then(() => {
      label.textContent = langData.copied;
      button.classList.add('copied');
      setTimeout(() => {
        label.textContent = langData.copy;
        button.classList.remove('copied');
      }, 1600);
    })
    .catch(() => {
      label.textContent = original;
    });
}

const emailValue = document.getElementById('emailValue').textContent.trim();
const discordValue = document.getElementById('discordValue').textContent.trim();

const copyButtons = document.querySelectorAll('[data-copy]');
copyButtons.forEach((button) => {
  button.addEventListener('click', (event) => {
    event.stopPropagation();
    const key = button.dataset.copy;
    if (key === 'email') {
      handleCopy(button, emailValue);
    }
    if (key === 'discord') {
      handleCopy(button, discordValue);
    }
  });
});

const actionLinks = document.querySelectorAll('.card-actions a');
actionLinks.forEach((link) => {
  link.addEventListener('click', (event) => event.stopPropagation());
});
