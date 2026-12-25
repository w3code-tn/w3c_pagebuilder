/*
 * This file is part of the "w3c_pagebuilder" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */
import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import Notification from '@typo3/backend/notification.js';
import '@typo3/backend/element/icon-element.js';

const STORAGE_KEY = 'w3c-pagebuilder-expanded';
const TRANSFER_TYPE = 'application/x-w3c-pagebuilder';

// Markup of the page module of TYPO3
export const Selectors = {
  wizardButton: 'typo3-backend-new-content-element-wizard-button',
  wizard: 'typo3-backend-new-record-wizard',
  newContent: '.t3js-page-new-ce',
  element: '.t3js-page-ce',
  dropZone: '.t3js-page-ce-dropzone-available',
  column: '[data-colpos]',
  header: '.module-docheader, .module-docheader > *',
};

/**
 * Palette of content elements at the right of the page module.
 * See preview.js for the one of the preview module.
 *
 * Every "new content" button of the page has the URL of the TYPO3 wizard for its position.
 * The palette shows the elements these wizards offer. When an element is dropped, it opens
 * the URL the wizard has for this element at this position.
 */
export class Palette extends HTMLElement {
  labels = {};
  /** Allowed elements by column, see getRestrictionKey() */
  allowed = new Map();
  items = new Map();
  /** Identifier of the element being dragged or placed */
  current = null;
  /** Positions shown for the current element: Map<zone, position> */
  zones = new Map();
  tooltip = null;
  controller = null;

  async connectedCallback() {
    this.labels = JSON.parse(this.getAttribute('labels'));
    this.controller = new AbortController();

    let categories;
    try {
      const positions = await this.loadPositions();
      if (positions.length === 0) {
        // The user cannot create content on this page
        return;
      }
      categories = await this.loadCategories(positions);
    } catch {
      Notification.error(this.labels['palette.title'], this.labels['palette.error']);
      return;
    }
    if (categories.length === 0 || !this.isConnected) {
      return;
    }
    this.renderPalette(categories);
    this.registerEvents();
  }

  disconnectedCallback() {
    this.controller?.abort();
  }

  label(key, value) {
    return this.labels[key].replace('%s', () => value);
  }

  async loadPositions() {
    return this.getPositions();
  }

  /** Positions of the page where the user can create content */
  getPositions(root = document) {
    return [...root.querySelectorAll(Selectors.wizardButton)].flatMap(button => {
      const zone = button.closest(Selectors.element)?.querySelector(`:scope > ${Selectors.dropZone}`);
      const column = button.closest(Selectors.column);
      return zone && column
        ? [{ zone, column, url: button.getAttribute('url'), newContent: button.closest(Selectors.newContent), restriction: this.getRestrictionKey(column) }]
        : [];
    });
  }

  /**
   * Columns with the same key allow the same elements: only one wizard is loaded for them.
   * Columns in containers have a number of their own, but can depend on the type of the container.
   */
  getRestrictionKey(column) {
    const { colpos, allowedContentTypes, disallowedContentTypes } = column.dataset;
    const container = column.parentElement.closest(`${Selectors.element}[data-uid]`);
    // The containers of this extension allow the same elements
    const containerType = container?.dataset.ctype?.replace(/^w3c_container_.*/, 'w3c_container');
    return [colpos, allowedContentTypes, disallowedContentTypes, containerType].join('|');
  }

  async loadWizard(url) {
    const response = await new AjaxRequest(url).get();
    const html = await response.resolve();
    const wizard = new DOMParser().parseFromString(html, 'text/html').querySelector(Selectors.wizard);
    if (wizard === null) {
      throw new Error('The answer does not contain the wizard');
    }
    return Object.values(JSON.parse(wizard.getAttribute('categories')));
  }

  /** The allowed elements depend on the column: the palette shows those of all columns */
  async loadCategories(positions) {
    const urls = new Map();
    positions.forEach(({ restriction, url }) => urls.has(restriction) || urls.set(restriction, url));
    const columns = await Promise.all([...urls].map(async ([restriction, url]) => [restriction, await this.loadWizard(url)]));

    const merged = new Map();
    columns.forEach(([restriction, categories]) => {
      this.allowed.set(restriction, new Set());
      categories.forEach(category => {
        const target = merged.get(category.identifier) ?? { label: category.label, items: new Map() };
        merged.set(category.identifier, target);
        category.items.forEach(item => {
          this.allowed.get(restriction).add(item.identifier);
          this.items.set(item.identifier, item);
          target.items.set(item.identifier, item);
        });
      });
    });
    return [...merged.values()].filter(category => category.items.size > 0);
  }

  renderPalette(categories) {
    this.setAttribute('role', 'region');
    this.setAttribute('aria-label', this.labels['palette.title']);

    const toggle = this.createElement('button', 'w3c-pagebuilder-toggle', { type: 'button' });
    toggle.addEventListener('click', () => this.toggleExpanded());

    const list = this.createElement('div', 'w3c-pagebuilder-list');
    categories.forEach(category => {
      const group = this.createElement('div', 'w3c-pagebuilder-group', { role: 'group', 'aria-label': category.label });
      const headline = this.createElement('div', 'w3c-pagebuilder-headline', { 'aria-hidden': 'true' });
      headline.textContent = category.label;
      group.append(headline, ...[...category.items.values()].map(item => this.renderItem(item)));
      list.append(group);
    });

    this.status = this.createElement('div', 'w3c-pagebuilder-status', { role: 'status' });
    this.tooltip = this.createElement('div', 'w3c-pagebuilder-tooltip', { hidden: '', 'aria-hidden': 'true' });
    this.append(toggle, list, this.status, this.tooltip);

    this.applyExpanded(this.readExpanded());
    document.documentElement.classList.add('w3c-pagebuilder-active');
    // Only once the palette is usable: otherwise there would be no way left to create content
    document.documentElement.classList.toggle('w3c-pagebuilder-hide-button', this.hasAttribute('hide-new-content-button'));
    this.updateTop();
  }

  renderItem(item) {
    const button = this.createElement('button', 'w3c-pagebuilder-item', {
      type: 'button',
      draggable: 'true',
      'aria-pressed': 'false',
      'data-identifier': item.identifier,
    });
    const icon = this.createElement('typo3-backend-icon', '', { identifier: item.icon || 'empty-empty', size: 'medium' });
    if (item.iconOverlay) {
      icon.setAttribute('overlay', item.iconOverlay);
    }
    const label = this.createElement('span', 'w3c-pagebuilder-label');
    label.textContent = item.label;
    button.append(icon, label);
    if (item.description) {
      button.setAttribute('aria-description', item.description);
    }
    return button;
  }

  createElement(name, className, attributes = {}) {
    const element = document.createElement(name);
    if (className) {
      element.className = className;
    }
    Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value));
    return element;
  }

  registerEvents() {
    const options = { signal: this.controller.signal };
    const capture = { ...options, capture: true };

    this.addEventListener('dragstart', event => this.onDragStart(event), options);
    this.addEventListener('dragend', () => this.stop(), options);
    this.addEventListener('click', event => {
      const button = event.target.closest('.w3c-pagebuilder-item');
      if (button) {
        this.onItemClick(button, event.detail === 0);
      }
    }, options);
    ['mouseover', 'focusin'].forEach(type => this.addEventListener(type, event => this.showTooltip(event), options));
    ['mouseleave', 'focusout', 'dragstart', 'click'].forEach(type => this.addEventListener(type, () => this.hideTooltip(), options));

    // Before the listeners of TYPO3, which expect an existing element
    window.addEventListener('drop', event => {
      const zone = this.getActiveZone(event);
      if (zone && event.dataTransfer.types.includes(TRANSFER_TYPE)) {
        event.preventDefault();
        event.stopImmediatePropagation();
        this.insert(zone);
      }
    }, capture);
    window.addEventListener('click', event => {
      const zone = this.getActiveZone(event);
      if (zone) {
        event.preventDefault();
        event.stopImmediatePropagation();
        this.insert(zone);
      }
    }, capture);
    window.addEventListener('keydown', event => this.onKeyDown(event), capture);

    // Scroll events of inner elements do not bubble
    window.addEventListener('scroll', () => this.updateTop(), { ...capture, passive: true });
    const observer = new ResizeObserver(() => this.updateTop());
    [document.documentElement, ...document.querySelectorAll(Selectors.header)].forEach(element => observer.observe(element));
    this.controller.signal.addEventListener('abort', () => observer.disconnect());
  }

  getActiveZone(event) {
    return this.current === null ? null : event.target.closest?.('.w3c-pagebuilder-zone') ?? null;
  }

  onDragStart(event) {
    const button = event.target.closest?.('.w3c-pagebuilder-item');
    if (!button) {
      return;
    }
    this.stop();
    if (!this.canStart()) {
      event.preventDefault();
      return;
    }
    event.dataTransfer.setData(TRANSFER_TYPE, button.dataset.identifier);
    // TYPO3 sets the effect to "copy" or "move" above its drop zones
    event.dataTransfer.effectAllowed = 'copyMove';
    // Browsers can cancel the drag if the page changes during this event
    setTimeout(() => this.start(button));
  }

  /** Alternative to drag and drop: choose an element, then its position */
  onItemClick(button, withKeyboard) {
    const isCurrent = this.current === button.dataset.identifier;
    this.stop();
    if (isCurrent || !this.canStart()) {
      return;
    }
    const zones = this.start(button);
    if (zones.length === 0) {
      this.stop();
      Notification.info(this.items.get(button.dataset.identifier).label, this.labels['position.none']);
      return;
    }
    button.setAttribute('aria-pressed', 'true');
    this.status.textContent = this.label('position.choose', this.items.get(this.current).label);
    if (withKeyboard) {
      this.focusZone(zones[0]);
    }
  }

  onKeyDown(event) {
    if (this.current === null) {
      return;
    }
    const zone = this.getActiveZone(event);
    if (event.key === 'Escape') {
      event.preventDefault();
      const button = this.querySelector('[aria-pressed="true"]');
      this.stop();
      button?.focus();
    } else if (zone && (event.key === 'Enter' || event.key === ' ')) {
      event.preventDefault();
      this.insert(zone);
    } else if (zone && ['Tab', 'ArrowDown', 'ArrowUp'].includes(event.key)) {
      // From position to position, without all the buttons in between
      event.preventDefault();
      const zones = [...this.zones.keys()];
      const step = event.key === 'ArrowUp' || (event.key === 'Tab' && event.shiftKey) ? -1 : 1;
      this.focusZone(zones.at((zones.indexOf(zone) + step) % zones.length));
    }
  }

  canStart() {
    return true;
  }

  /** Shows the positions where the element is allowed */
  start(button) {
    this.current = button.dataset.identifier;
    const label = this.label('position.insert', this.items.get(this.current).label);
    const positions = this.getPositions().filter(({ restriction }) => this.allowed.get(restriction)?.has(this.current));
    this.zones = this.openZones(positions);
    this.zones.forEach((position, zone) => {
      zone.classList.add('active', 'w3c-pagebuilder-zone');
      zone.setAttribute('role', 'button');
      zone.setAttribute('tabindex', '0');
      const fullLabel = position.columnName ? `${label} (${position.columnName})` : label;
      zone.setAttribute('aria-label', fullLabel);
      zone.dataset.label = position.shortLabel ?? fullLabel;
    });
    return [...this.zones.keys()];
  }

  stop() {
    this.current = null;
    this.querySelectorAll('[aria-pressed="true"]').forEach(button => button.setAttribute('aria-pressed', 'false'));
    if (this.status) {
      this.status.textContent = '';
    }
    this.zones.forEach((position, zone) => {
      zone.classList.remove('active', 'w3c-pagebuilder-zone', 't3-page-ce-dropzone-possible');
      ['role', 'tabindex', 'aria-label', 'data-label'].forEach(name => zone.removeAttribute(name));
    });
    this.closeZones(this.zones);
    this.zones = new Map();
  }

  /** The page module already has a drop zone at every position */
  openZones(positions) {
    return new Map(positions.map(position => {
      position.zone.hidden = false;
      position.newContent.hidden = true;
      return [position.zone, position];
    }));
  }

  closeZones(zones) {
    zones.forEach(({ zone, newContent }) => {
      zone.hidden = true;
      newContent.hidden = false;
    });
  }

  focusZone(zone) {
    zone.focus();
  }

  async insert(zone) {
    const identifier = this.current;
    const position = this.zones.get(zone);
    this.stop();
    try {
      const items = (await this.loadWizard(position.url)).flatMap(category => category.items);
      const url = items.find(item => item.identifier === identifier).url;
      const { Backend, ModuleMenu } = window.top.TYPO3;
      // Same as in the wizard of TYPO3
      Backend.ContentContainer.setUrl(url.replace(/_CURRENT_MODULE_/g, ModuleMenu.App.getCurrentModule() ?? ''));
    } catch {
      Notification.error(this.items.get(identifier).label, this.labels['position.error']);
    }
  }

  readExpanded() {
    try {
      return localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
      return false;
    }
  }

  toggleExpanded() {
    const expanded = !this.classList.contains('expanded');
    this.applyExpanded(expanded);
    try {
      localStorage.setItem(STORAGE_KEY, expanded ? '1' : '0');
    } catch {
      // The choice is only kept until the page is reloaded
    }
  }

  applyExpanded(expanded) {
    this.classList.toggle('expanded', expanded);
    document.documentElement.classList.toggle('w3c-pagebuilder-expanded', expanded);
    const toggle = this.querySelector('.w3c-pagebuilder-toggle');
    const label = this.labels[expanded ? 'palette.collapse' : 'palette.expand'];
    toggle.setAttribute('aria-label', label);
    toggle.title = label;
    toggle.replaceChildren(this.createElement('typo3-backend-icon', '', {
      identifier: expanded ? 'actions-chevron-right' : 'actions-chevron-left',
      size: 'small',
    }));
  }

  /** Below the header of the module, which gets smaller when scrolling */
  updateTop() {
    const bottoms = [...document.querySelectorAll(Selectors.header)].map(element => element.getBoundingClientRect().bottom);
    this.style.top = `${Math.max(0, ...bottoms)}px`;
  }

  showTooltip(event) {
    const button = event.target.closest('.w3c-pagebuilder-item');
    if (!button || this.classList.contains('expanded') || this.current !== null) {
      this.hideTooltip();
      return;
    }
    this.tooltip.textContent = this.items.get(button.dataset.identifier).label;
    this.tooltip.hidden = false;
    const { top, height } = button.getBoundingClientRect();
    this.tooltip.style.top = `${top + height / 2}px`;
  }

  hideTooltip() {
    this.tooltip.hidden = true;
  }
}

if (!customElements.get('w3c-pagebuilder-palette')) {
  customElements.define('w3c-pagebuilder-palette', Palette);
}
