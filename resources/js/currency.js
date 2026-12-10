/**
 * Currency Converter page (/currency).
 *
 * Ported from the standalone AutoCurrencies.html tool. The theme toggle and the
 * page chrome are deliberately absent: the shared layout already owns both, and
 * app.js drives the day/night switch off <html data-theme>.
 */

const CURRENCIES = [
  { code: 'AED', name: 'Emirati Dirham', flag: '🇦🇪' },
  { code: 'AFN', name: 'Afghan Afghani', flag: '🇦🇫' },
  { code: 'ALL', name: 'Albanian Lek', flag: '🇦🇱' },
  { code: 'AMD', name: 'Armenian Dram', flag: '🇦🇲' },
  { code: 'ANG', name: 'Dutch Guilder', flag: '🇳🇱' },
  { code: 'AOA', name: 'Angolan Kwanza', flag: '🇦🇴' },
  { code: 'ARS', name: 'Argentine Peso', flag: '🇦🇷' },
  { code: 'AUD', name: 'Australian Dollar', flag: '🇦🇺' },
  { code: 'AWG', name: 'Aruban Florin', flag: '🇦🇼' },
  { code: 'AZN', name: 'Azerbaijani Manat', flag: '🇦🇿' },
  { code: 'BAM', name: 'Bosnian Convertible Mark', flag: '🇧🇦' },
  { code: 'BBD', name: 'Barbadian Dollar', flag: '🇧🇧' },
  { code: 'BDT', name: 'Bangladeshi Taka', flag: '🇧🇩' },
  { code: 'BGN', name: 'Bulgarian Lev', flag: '🇧🇬' },
  { code: 'BHD', name: 'Bahraini Dinar', flag: '🇧🇭' },
  { code: 'BIF', name: 'Burundian Franc', flag: '🇧🇮' },
  { code: 'BMD', name: 'Bermudian Dollar', flag: '🇧🇲' },
  { code: 'BND', name: 'Bruneian Dollar', flag: '🇧🇳' },
  { code: 'BOB', name: 'Bolivian Boliviano', flag: '🇧🇴' },
  { code: 'BRL', name: 'Brazilian Real', flag: '🇧🇷' },
  { code: 'BSD', name: 'Bahamian Dollar', flag: '🇧🇸' },
  { code: 'BTN', name: 'Bhutanese Ngultrum', flag: '🇧🇹' },
  { code: 'BWP', name: 'Botswanan Pula', flag: '🇧🇼' },
  { code: 'BYN', name: 'Belarusian Ruble', flag: '🇧🇾' },
  { code: 'BZD', name: 'Belizean Dollar', flag: '🇧🇿' },
  { code: 'CAD', name: 'Canadian Dollar', flag: '🇨🇦' },
  { code: 'CDF', name: 'Congolese Franc', flag: '🇨🇩' },
  { code: 'CHF', name: 'Swiss Franc', flag: '🇨🇭' },
  { code: 'CLP', name: 'Chilean Peso', flag: '🇨🇱' },
  { code: 'CNY', name: 'Chinese Yuan', flag: '🇨🇳' },
  { code: 'COP', name: 'Colombian Peso', flag: '🇨🇴' },
  { code: 'CRC', name: 'Costa Rican Colon', flag: '🇨🇷' },
  { code: 'CUP', name: 'Cuban Peso', flag: '🇨🇺' },
  { code: 'CVE', name: 'Cape Verdean Escudo', flag: '🇨🇻' },
  { code: 'CZK', name: 'Czech Koruna', flag: '🇨🇿' },
  { code: 'DJF', name: 'Djiboutian Franc', flag: '🇩🇯' },
  { code: 'DKK', name: 'Danish Krone', flag: '🇩🇰' },
  { code: 'DOP', name: 'Dominican Peso', flag: '🇩🇴' },
  { code: 'DZD', name: 'Algerian Dinar', flag: '🇩🇿' },
  { code: 'EGP', name: 'Egyptian Pound', flag: '🇪🇬' },
  { code: 'ERN', name: 'Eritrean Nakfa', flag: '🇪🇷' },
  { code: 'ETB', name: 'Ethiopian Birr', flag: '🇪🇹' },
  { code: 'EUR', name: 'Euro', flag: '🇪🇺' },
  { code: 'FJD', name: 'Fijian Dollar', flag: '🇫🇯' },
  { code: 'FKP', name: 'Falkland Island Pound', flag: '🇫🇰' },
  { code: 'GBP', name: 'British Pound', flag: '🇬🇧' },
  { code: 'GEL', name: 'Georgian Lari', flag: '🇬🇪' },
  { code: 'GHS', name: 'Ghanaian Cedi', flag: '🇬🇭' },
  { code: 'GIP', name: 'Gibraltar Pound', flag: '🇬🇮' },
  { code: 'GMD', name: 'Gambian Dalasi', flag: '🇬🇲' },
  { code: 'GNF', name: 'Guinean Franc', flag: '🇬🇳' },
  { code: 'GTQ', name: 'Guatemalan Quetzal', flag: '🇬🇹' },
  { code: 'GYD', name: 'Guyanese Dollar', flag: '🇬🇾' },
  { code: 'HKD', name: 'Hong Kong Dollar', flag: '🇭🇰' },
  { code: 'HNL', name: 'Honduran Lempira', flag: '🇭🇳' },
  { code: 'HRK', name: 'Croatian Kuna', flag: '🇭🇷' },
  { code: 'HTG', name: 'Haitian Gourde', flag: '🇭🇹' },
  { code: 'HUF', name: 'Hungarian Forint', flag: '🇭🇺' },
  { code: 'IDR', name: 'Indonesian Rupiah', flag: '🇮🇩' },
  { code: 'ILS', name: 'Israeli Shekel', flag: '🇮🇱' },
  { code: 'INR', name: 'Indian Rupee', flag: '🇮🇳' },
  { code: 'IQD', name: 'Iraqi Dinar', flag: '🇮🇶' },
  { code: 'IRR', name: 'Iranian Rial', flag: '🇮🇷' },
  { code: 'ISK', name: 'Icelandic Krona', flag: '🇮🇸' },
  { code: 'JMD', name: 'Jamaican Dollar', flag: '🇯🇲' },
  { code: 'JOD', name: 'Jordanian Dinar', flag: '🇯🇴' },
  { code: 'JPY', name: 'Japanese Yen', flag: '🇯🇵' },
  { code: 'KES', name: 'Kenyan Shilling', flag: '🇰🇪' },
  { code: 'KGS', name: 'Kyrgyzstani Som', flag: '🇰🇬' },
  { code: 'KHR', name: 'Cambodian Riel', flag: '🇰🇭' },
  { code: 'KMF', name: 'Comorian Franc', flag: '🇰🇲' },
  { code: 'KRW', name: 'South Korean Won', flag: '🇰🇷' },
  { code: 'KWD', name: 'Kuwaiti Dinar', flag: '🇰🇼' },
  { code: 'KYD', name: 'Caymanian Dollar', flag: '🇰🇾' },
  { code: 'KZT', name: 'Kazakhstani Tenge', flag: '🇰🇿' },
  { code: 'LAK', name: 'Lao Kip', flag: '🇱🇦' },
  { code: 'LBP', name: 'Lebanese Pound', flag: '🇱🇧' },
  { code: 'LKR', name: 'Sri Lankan Rupee', flag: '🇱🇰' },
  { code: 'LRD', name: 'Liberian Dollar', flag: '🇱🇷' },
  { code: 'LSL', name: 'Basotho Loti', flag: '🇱🇸' },
  { code: 'LYD', name: 'Libyan Dinar', flag: '🇱🇾' },
  { code: 'MAD', name: 'Moroccan Dirham', flag: '🇲🇦' },
  { code: 'MDL', name: 'Moldovan Leu', flag: '🇲🇩' },
  { code: 'MGA', name: 'Malagasy Ariary', flag: '🇲🇬' },
  { code: 'MKD', name: 'Macedonian Denar', flag: '🇲🇰' },
  { code: 'MMK', name: 'Burmese Kyat', flag: '🇲🇲' },
  { code: 'MNT', name: 'Mongolian Tugrik', flag: '🇲🇳' },
  { code: 'MOP', name: 'Macau Pataca', flag: '🇲🇴' },
  { code: 'MRU', name: 'Mauritanian Ouguiya', flag: '🇲🇷' },
  { code: 'MUR', name: 'Mauritian Rupee', flag: '🇲🇺' },
  { code: 'MVR', name: 'Maldivian Rufiyaa', flag: '🇲🇻' },
  { code: 'MWK', name: 'Malawian Kwacha', flag: '🇲🇼' },
  { code: 'MXN', name: 'Mexican Peso', flag: '🇲🇽' },
  { code: 'MYR', name: 'Malaysian Ringgit', flag: '🇲🇾' },
  { code: 'MZN', name: 'Mozambican Metical', flag: '🇲🇿' },
  { code: 'NAD', name: 'Namibian Dollar', flag: '🇳🇦' },
  { code: 'NGN', name: 'Nigerian Naira', flag: '🇳🇬' },
  { code: 'NIO', name: 'Nicaraguan Cordoba', flag: '🇳🇮' },
  { code: 'NOK', name: 'Norwegian Krone', flag: '🇳🇴' },
  { code: 'NPR', name: 'Nepalese Rupee', flag: '🇳🇵' },
  { code: 'NZD', name: 'New Zealand Dollar', flag: '🇳🇿' },
  { code: 'OMR', name: 'Omani Rial', flag: '🇴🇲' },
  { code: 'PAB', name: 'Panamanian Balboa', flag: '🇵🇦' },
  { code: 'PEN', name: 'Peruvian Sol', flag: '🇵🇪' },
  { code: 'PGK', name: 'Papua New Guinean Kina', flag: '🇵🇬' },
  { code: 'PHP', name: 'Philippine Peso', flag: '🇵🇭' },
  { code: 'PKR', name: 'Pakistani Rupee', flag: '🇵🇰' },
  { code: 'PLN', name: 'Polish Zloty', flag: '🇵🇱' },
  { code: 'PYG', name: 'Paraguayan Guarani', flag: '🇵🇾' },
  { code: 'QAR', name: 'Qatari Riyal', flag: '🇶🇦' },
  { code: 'RON', name: 'Romanian Leu', flag: '🇷🇴' },
  { code: 'RSD', name: 'Serbian Dinar', flag: '🇷🇸' },
  { code: 'RUB', name: 'Russian Ruble', flag: '🇷🇺' },
  { code: 'RWF', name: 'Rwandan Franc', flag: '🇷🇼' },
  { code: 'SAR', name: 'Saudi Riyal', flag: '🇸🇦' },
  { code: 'SBD', name: 'Solomon Islander Dollar', flag: '🇸🇧' },
  { code: 'SCR', name: 'Seychellois Rupee', flag: '🇸🇨' },
  { code: 'SDG', name: 'Sudanese Pound', flag: '🇸🇩' },
  { code: 'SEK', name: 'Swedish Krona', flag: '🇸🇪' },
  { code: 'SGD', name: 'Singapore Dollar', flag: '🇸🇬' },
  { code: 'SHP', name: 'Saint Helenian Pound', flag: '🇸🇭' },
  { code: 'SLE', name: 'Sierra Leonean Leone', flag: '🇸🇱' },
  { code: 'SOS', name: 'Somali Shilling', flag: '🇸🇴' },
  { code: 'SRD', name: 'Surinamese Dollar', flag: '🇸🇷' },
  { code: 'SSP', name: 'South Sudanese Pound', flag: '🇸🇸' },
  { code: 'STN', name: 'Sao Tomean Dobra', flag: '🇸🇹' },
  { code: 'SYP', name: 'Syrian Pound', flag: '🇸🇾' },
  { code: 'SZL', name: 'Swazi Lilangeni', flag: '🇸🇿' },
  { code: 'THB', name: 'Thai Baht', flag: '🇹🇭' },
  { code: 'TJS', name: 'Tajikistani Somoni', flag: '🇹🇯' },
  { code: 'TMT', name: 'Turkmenistani Manat', flag: '🇹🇲' },
  { code: 'TND', name: 'Tunisian Dinar', flag: '🇹🇳' },
  { code: 'TOP', name: 'Tongan Paanga', flag: '🇹🇴' },
  { code: 'TRY', name: 'Turkish Lira', flag: '🇹🇷' },
  { code: 'TTD', name: 'Trinidadian Dollar', flag: '🇹🇹' },
  { code: 'TWD', name: 'New Taiwan Dollar', flag: '🇹🇼' },
  { code: 'TZS', name: 'Tanzanian Shilling', flag: '🇹🇿' },
  { code: 'UAH', name: 'Ukrainian Hryvnia', flag: '🇺🇦' },
  { code: 'UGX', name: 'Ugandan Shilling', flag: '🇺🇬' },
  { code: 'USD', name: 'US Dollar', flag: '🇺🇸' },
  { code: 'UYU', name: 'Uruguayan Peso', flag: '🇺🇾' },
  { code: 'UZS', name: 'Uzbekistani Som', flag: '🇺🇿' },
  { code: 'VES', name: 'Venezuelan Bolivar', flag: '🇻🇪' },
  { code: 'VND', name: 'Vietnamese Dong', flag: '🇻🇳' },
  { code: 'VUV', name: 'Ni-Vanuatu Vatu', flag: '🇻🇺' },
  { code: 'WST', name: 'Samoan Tala', flag: '🇼🇸' },
  { code: 'XAF', name: 'Central African CFA Franc', flag: '🇨🇲' },
  { code: 'XCD', name: 'East Caribbean Dollar', flag: '🇦🇬' },
  { code: 'XOF', name: 'West African CFA Franc', flag: '🇸🇳' },
  { code: 'XPF', name: 'CFP Franc', flag: '🇵🇫' },
  { code: 'YER', name: 'Yemeni Rial', flag: '🇾🇪' },
  { code: 'ZAR', name: 'South African Rand', flag: '🇿🇦' },
  { code: 'ZMW', name: 'Zambian Kwacha', flag: '🇿🇲' },
  { code: 'ZWL', name: 'Zimbabwean Dollar', flag: '🇿🇼' },
];

const MAX_CURRENCIES = 12;
const MAX_RECENT = 8;
const STORAGE_KEY_SELECTED = 'staffhub-currency:selected';
const STORAGE_KEY_RECENT = 'staffhub-currency:recent';

/**
 * Shown on a first visit. The original tool defaulted to the first twelve
 * currencies alphabetically, which put nobody's working currencies on screen.
 */
const DEFAULT_CODES = ['SGD', 'USD', 'EUR', 'GBP', 'CNY', 'MYR', 'INR', 'JPY', 'AUD', 'HKD', 'KRW', 'THB'];

const byName = (a, b) => a.name.localeCompare(b.name);
const allCurrencies = [...CURRENCIES].sort(byName);
const currencyByCode = new Map(allCurrencies.map((c) => [c.code, c]));

const CHECK_SVG = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';

const page = document.getElementById('currency-tool');
if (page) {
  boot(page);
}

function boot(page) {
  const $ = (id) => page.querySelector(`#${id}`);
  const grid = $('cc-grid');
  const list = $('cc-list');
  const modal = $('cc-modal');
  const backdrop = $('cc-backdrop');
  const trigger = $('cc-pick-btn');
  const searchInput = $('cc-search');
  const countBadge = $('cc-count');
  const clearBtn = $('cc-clear');
  const doneBtn = $('cc-done');
  const resetBtn = $('cc-reset');
  const statusEl = $('cc-status');
  const statusText = $('cc-status-text');
  const updatedEl = $('cc-updated');
  const recentSection = $('cc-recent');
  const recentChips = $('cc-recent-chips');

  let rates = {};
  let lastFocusedEl = null;
  let recentCodes = loadJSON(STORAGE_KEY_RECENT, []).filter((c) => typeof c === 'string');
  let selectedCurrencies = loadSelected();

  /* ---------------- storage ---------------- */
  function loadJSON(key, fallback) {
    try {
      const raw = localStorage.getItem(key);
      if (!raw) return fallback;
      const parsed = JSON.parse(raw);
      return parsed == null ? fallback : parsed;
    } catch (error) {
      console.warn('Could not read', key, error);
      return fallback;
    }
  }

  function saveJSON(key, value) {
    try {
      localStorage.setItem(key, JSON.stringify(value));
    } catch (error) {
      console.warn('Could not write', key, error);
    }
  }

  function loadSelected() {
    const saved = loadJSON(STORAGE_KEY_SELECTED, []);
    if (Array.isArray(saved) && saved.length > 0) {
      const valid = saved
        .map((code) => currencyByCode.get(code))
        .filter(Boolean)
        .slice(0, MAX_CURRENCIES);
      if (valid.length > 0) return valid;
    }
    return DEFAULT_CODES.map((code) => currencyByCode.get(code)).filter(Boolean);
  }

  function persistSelected() {
    saveJSON(STORAGE_KEY_SELECTED, selectedCurrencies.map((c) => c.code));
  }

  function persistRecent() {
    saveJSON(STORAGE_KEY_RECENT, recentCodes);
  }

  /* ---------------- formatting ---------------- */
  function formatNumber(n) {
    if (n === 0) return '0';
    const abs = Math.abs(n);
    if (abs !== 0 && (abs < 0.01 || abs >= 1e9)) return n.toExponential(2);
    return parseFloat(n.toFixed(2)).toString();
  }

  /* ---------------- grid ---------------- */
  function renderGrid() {
    const frag = document.createDocumentFragment();

    // Bank feeds re-anchor the rate line to the quoting bank's own currency
    // (BNM/HLB quote MYR per unit, MAS/OCBC quote SGD), mid-market stays USD.
    let anchorCode = rateBase;
    let anchorRate = effRate(anchorCode);
    if (anchorRate == null) {
      anchorCode = 'USD';
      anchorRate = effRate('USD');
    }

    selectedCurrencies.forEach((currency) => {
      const rate = effRate(currency.code);
      let rateLine = '';
      if (rate != null && anchorRate != null) {
        const markedUp = marginActive() && (currency.code === 'USD') !== (anchorCode === 'USD');
        const srcLabel = ` · ${SOURCE_SHORT[rateSource]}${markedUp ? ' +5%' : ''}`;
        rateLine = `<span class="cc-rate-strong">1 ${anchorCode}</span> = ${formatNumber(rate / anchorRate)} ${currency.code}<span class="cc-rate-src">${srcLabel}</span>`;
      } else if (ratesLoaded && rateSource !== 'mid') {
        rateLine = '<span class="cc-rate-missing">No official quote for this currency</span>';
      }

      const card = document.createElement('div');
      card.className = 'cc-card';
      card.innerHTML = `
        <div class="cc-card-head">
          <span class="cc-flag" aria-hidden="true">${currency.flag}</span>
          <span class="cc-info">
            <span class="cc-code">${currency.code}</span>
            <span class="cc-name">${currency.name}</span>
          </span>
        </div>
        <input type="number" id="cc-input-${currency.code}" placeholder="0.00"
               inputmode="decimal" autocomplete="off" data-code="${currency.code}"
               aria-label="Amount in ${currency.name}">
        <div class="cc-rate">${rateLine}</div>
      `;
      frag.appendChild(card);
    });

    grid.innerHTML = '';
    grid.appendChild(frag);
  }

  /* ---------------- picker ---------------- */
  function renderList(filter = '') {
    const needle = filter.trim().toLowerCase();
    const filtered = allCurrencies.filter((c) =>
      c.name.toLowerCase().includes(needle) || c.code.toLowerCase().includes(needle)
    );

    const frag = document.createDocumentFragment();

    if (filtered.length === 0) {
      const empty = document.createElement('div');
      empty.className = 'cc-empty';
      empty.textContent = 'No currencies match your search.';
      frag.appendChild(empty);
    }

    filtered.forEach((currency) => {
      const isSelected = selectedCurrencies.some((c) => c.code === currency.code);
      const item = document.createElement('div');
      item.className = 'cc-row' + (isSelected ? ' selected' : '');
      item.setAttribute('role', 'option');
      item.setAttribute('aria-selected', isSelected ? 'true' : 'false');
      item.setAttribute('data-code', currency.code);
      item.setAttribute('tabindex', '0');
      item.innerHTML = `
        <span class="cc-check" aria-hidden="true">${CHECK_SVG}</span>
        <span class="cc-row-label">
          <span class="cc-flag">${currency.flag}</span>
          <span class="cc-row-name">${currency.name}<span class="cc-row-code">${currency.code}</span></span>
        </span>
      `;
      frag.appendChild(item);
    });

    list.innerHTML = '';
    list.appendChild(frag);
  }

  function renderRecent() {
    const hasFilter = searchInput.value.trim().length > 0;
    if (hasFilter || recentCodes.length === 0) {
      recentSection.hidden = true;
      return;
    }
    recentSection.hidden = false;

    const frag = document.createDocumentFragment();
    recentCodes.forEach((code) => {
      const currency = currencyByCode.get(code);
      if (!currency) return;
      const isSelected = selectedCurrencies.some((c) => c.code === code);
      const chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'cc-chip' + (isSelected ? ' is-selected' : '');
      chip.setAttribute('data-code', code);
      chip.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
      chip.title = `${isSelected ? 'Remove' : 'Add'} ${currency.name} (${code})`;
      chip.innerHTML = `
        <span class="cc-chip-flag">${currency.flag}</span>
        <span class="cc-chip-code">${code}</span>
        ${isSelected ? '<span class="cc-chip-x" aria-hidden="true">×</span>' : ''}
      `;
      frag.appendChild(chip);
    });
    recentChips.innerHTML = '';
    recentChips.appendChild(frag);
  }

  function updateCount() {
    countBadge.textContent = selectedCurrencies.length;
  }

  function pushRecent(code) {
    recentCodes = recentCodes.filter((c) => c !== code);
    recentCodes.unshift(code);
    if (recentCodes.length > MAX_RECENT) recentCodes.length = MAX_RECENT;
    persistRecent();
  }

  function flashCountBadge() {
    countBadge.animate(
      [
        { background: 'var(--danger)', color: '#fff', transform: 'scale(1.18)' },
        { background: 'var(--accent)', color: '#fff', transform: 'scale(1)' },
      ],
      { duration: 600, easing: 'ease-out' }
    );
  }

  function toggleCurrency(code) {
    const currency = currencyByCode.get(code);
    if (!currency) return;

    const wasSelected = selectedCurrencies.some((c) => c.code === code);
    const index = selectedCurrencies.findIndex((c) => c.code === code);

    if (index > -1) {
      selectedCurrencies.splice(index, 1);
    } else {
      if (selectedCurrencies.length >= MAX_CURRENCIES) {
        flashCountBadge();
        return;
      }
      selectedCurrencies.push(currency);
      pushRecent(code);
    }

    persistSelected();
    searchInput.value = '';

    updateCount();
    renderGrid();
    renderList('');
    renderRecent();
  }

  function clearAll() {
    if (selectedCurrencies.length === 0) return;
    selectedCurrencies = [];
    persistSelected();
    updateCount();
    renderGrid();
    renderList(searchInput.value);
    renderRecent();
  }

  /* ---------------- modal ---------------- */
  function openModal() {
    lastFocusedEl = document.activeElement;
    backdrop.hidden = false;
    requestAnimationFrame(() => {
      backdrop.classList.add('open');
      modal.classList.add('open');
    });
    trigger.setAttribute('aria-expanded', 'true');
    searchInput.value = '';
    renderList();
    renderRecent();
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => searchInput.focus());
  }

  function closeModal() {
    backdrop.classList.remove('open');
    modal.classList.remove('open');
    trigger.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
    window.setTimeout(() => {
      backdrop.hidden = true;
    }, 220);
    if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') lastFocusedEl.focus();
  }

  /* ---------------- conversion ---------------- */
  function handleInput(sourceCode, value) {
    const numValue = parseFloat(value);

    if (Number.isNaN(numValue) || value === '') {
      selectedCurrencies.forEach((c) => {
        if (c.code !== sourceCode) {
          const el = document.getElementById(`cc-input-${c.code}`);
          if (el) el.value = '';
        }
      });
      return;
    }

    const sourceRate = effRate(sourceCode);
    if (!sourceRate) return;
    const usdValue = numValue / sourceRate;

    selectedCurrencies.forEach((c) => {
      if (c.code === sourceCode) return;
      const targetInput = document.getElementById(`cc-input-${c.code}`);
      if (!targetInput) return;
      const targetRate = effRate(c.code);
      if (!targetRate) return;
      targetInput.value = formatNumber(usdValue * targetRate);
    });
  }

  function resetValues() {
    lastInput = null;
    selectedCurrencies.forEach((c) => {
      const el = document.getElementById(`cc-input-${c.code}`);
      if (el) el.value = '';
    });
  }

  function markOffline(message) {
    statusEl.classList.remove('is-live');
    statusEl.classList.add('is-offline');
    statusText.textContent = message || 'Rates unavailable';
  }

  /* ---------------- events ---------------- */
  trigger.addEventListener('click', () => {
    modal.classList.contains('open') ? closeModal() : openModal();
  });

  modal.addEventListener('click', (e) => {
    const item = e.target.closest('.cc-row');
    if (item) toggleCurrency(item.getAttribute('data-code'));
  });

  modal.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeModal();
    if (e.key === 'Enter' || e.key === ' ') {
      const item = e.target.closest('.cc-row');
      if (item) {
        e.preventDefault();
        toggleCurrency(item.getAttribute('data-code'));
      }
    }
  });

  backdrop.addEventListener('click', closeModal);

  searchInput.addEventListener('input', (e) => {
    renderList(e.target.value);
    renderRecent();
  });

  recentChips.addEventListener('click', (e) => {
    const chip = e.target.closest('.cc-chip');
    if (chip) toggleCurrency(chip.getAttribute('data-code'));
  });

  clearBtn.addEventListener('click', clearAll);
  doneBtn.addEventListener('click', closeModal);
  resetBtn.addEventListener('click', resetValues);

  grid.addEventListener('input', (e) => {
    const target = e.target;
    if (target.tagName === 'INPUT' && target.hasAttribute('data-code')) {
      lastInput = { code: target.getAttribute('data-code'), value: target.value };
      handleInput(target.getAttribute('data-code'), target.value);
    }
  });

  grid.addEventListener('focusin', (e) => {
    if (e.target.tagName === 'INPUT') e.target.select();
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal.classList.contains('open')) closeModal();
  });

  /* ---------------- rate sources ---------------- */
  const srcToggle = page.querySelector('.cc-src-toggle');
  const srcButtons = [...page.querySelectorAll('.cc-src-btn')];
  const srcHint = $('cc-src-hint');
  const SOURCE_HINTS = {
    mid: 'Interbank middle rate, what you see on most converters.',
    bnm: 'Official Bank Negara Malaysia quotes (MYR-based), updated each business day.',
    hlb: 'Hong Leong Bank counter rates (MYR-based), mid of its buying and selling price.',
    mas: 'Official Monetary Authority of Singapore quotes (SGD-based), updated each business day.',
    ocbc: 'OCBC Singapore rates (SGD-based), mid of its buying and selling price.',
  };
  const SOURCE_SHORT = { mid: 'Mid-market', bnm: 'BNM', hlb: 'HLB', mas: 'MAS', ocbc: 'OCBC' };
  let rateSource = 'mid';
  let rateBase = 'USD';
  let ratesLoaded = false;

  /* ---------------- sales margin ----------------
   * Sales colleagues quote customers in MYR/SGD while suppliers bill in
   * USD/MYR. The +5% toggle marks up the selected bank rate so the MYR/SGD
   * boxes read as a ready selling price. Mid-market is a reference rate and
   * deliberately excluded.
   */
  const MARGIN_MULTIPLIER = 1.05;
  const STORAGE_KEY_MARGIN = 'staffhub-currency:margin';
  const marginBtn = $('cc-margin-btn');
  let marginOn = loadJSON(STORAGE_KEY_MARGIN, false) === true;
  let lastInput = null;

  function marginActive() {
    return marginOn && rateSource !== 'mid';
  }

  function effRate(code) {
    const rate = rates[code];
    if (rate == null) return rate;
    // USD is the anchor: marking it up too would cancel the margin out
    // whenever the amount is typed into the USD box.
    if (code === 'USD' || !marginActive()) return rate;
    return rate * MARGIN_MULTIPLIER;
  }

  function setMarginBtn() {
    const active = marginActive();
    marginBtn.classList.toggle('is-active', active);
    marginBtn.setAttribute('aria-pressed', active ? 'true' : 'false');
    marginBtn.disabled = rateSource === 'mid';
  }

  marginBtn.addEventListener('click', () => {
    marginOn = !marginOn;
    saveJSON(STORAGE_KEY_MARGIN, marginOn);
    setMarginBtn();
    renderGrid();
    if (lastInput) {
      const sourceInput = document.getElementById('cc-input-' + lastInput.code);
      if (sourceInput) sourceInput.value = lastInput.value;
      handleInput(lastInput.code, lastInput.value);
    }
  });

  function setSourceButtons() {
    srcButtons.forEach((btn) => {
      const active = btn.getAttribute('data-source') === rateSource;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    if (srcHint) srcHint.textContent = SOURCE_HINTS[rateSource] || '';
  }

  function markLoading(message) {
    statusEl.classList.remove('is-live', 'is-offline');
    statusText.textContent = message;
  }

  /** Mid-market feed, fetched directly by the browser (CORS-enabled). */
  function loadMidRates() {
    return fetch('https://open.er-api.com/v6/latest/USD')
      .then((response) => response.json())
      .then((data) => {
        if (data.result !== 'success') throw new Error('Rate feed returned an error');
        return {
          rates: data.rates,
          base: 'USD',
          label: 'Mid-market rates',
          stamp: new Date().toLocaleString('en-GB', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }),
        };
      });
  }

  /** Central-bank feeds, proxied through the app (no CORS, cached server-side). */
  function loadBankRates(source) {
    return fetch('/currency/rates?source=' + encodeURIComponent(source))
      .then((response) =>
        response.json().then((body) => ({ ok: response.ok, body }))
      )
      .then(({ ok, body }) => {
        if (!ok || !body || !body.rates) {
          throw new Error((body && body.message) || 'Rate feed unavailable');
        }
        return {
          rates: body.rates,
          base: body.base || 'USD',
          label: body.label + (body.stale ? ' (cached)' : ''),
          stamp: body.date || '',
        };
      });
  }

  function applyRates(payload) {
    rates = payload.rates;
    rateBase = payload.base || 'USD';
    ratesLoaded = true;
    persistSelected();
    renderList();
    renderRecent();
    renderGrid();

    updatedEl.textContent = payload.label + (payload.stamp ? ' · ' + payload.stamp : '');
    statusEl.classList.remove('is-offline');
    statusEl.classList.add('is-live');
    statusText.textContent = 'Live rates';
    page.classList.remove('is-loading');
  }

  function switchSource(source) {
    if (source === rateSource) return;
    const previous = rateSource;
    rateSource = source;
    ratesLoaded = false;
    setSourceButtons();
    setMarginBtn();
    markLoading('Loading ' + (source === 'mid' ? 'mid-market' : source.toUpperCase()) + ' rates…');

    const request = source === 'mid' ? loadMidRates() : loadBankRates(source);
    request.then(applyRates).catch((error) => {
      console.error(error);
      rateSource = previous;
      ratesLoaded = true;
      setSourceButtons();
      setMarginBtn();
      markOffline('Could not load that rate source. Check the network and try again.');
    });
  }

  srcToggle.addEventListener('click', (e) => {
    const btn = e.target.closest('.cc-src-btn');
    if (btn) switchSource(btn.getAttribute('data-source'));
  });

  /* ---------------- boot ---------------- */
  renderGrid();
  updateCount();
  setSourceButtons();
  setMarginBtn();

  loadMidRates()
    .then(applyRates)
    .catch((error) => {
      console.error(error);
      markOffline('Could not reach the rates service');
      page.classList.remove('is-loading');
      grid.innerHTML = '<div class="cc-empty cc-empty--wide">Exchange rates could not be loaded. Check the network connection and reload the page.</div>';
    });
}
