/*
 * This file is part of the "w3c_pagebuilder" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */
import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import Notification from '@typo3/backend/notification.js';
import { Palette, Selectors } from '@w3code/w3c-pagebuilder/palette.js';

const ZONE_HEIGHT = 28;
const ZONE_MIN_WIDTH = 160;
const SCROLL_MARGIN = 60;
const SCROLL_STEP = 12;

/**
 * Palette of the preview module, which shows the page of the website in an iframe.
 *
 * The positions come from the columns of the page module. Their place in the page is found
 * with the anchors (id="c123") that TYPO3 adds to the content elements. The drop zones are
 * in a layer above the iframe: the page itself is not changed.
 */
class PreviewPalette extends Palette {
  positions = [];
  iframe = null;
  overlay = null;
  /** Path of the page when it was loaded first, after redirects */
  path = null;
  pointerY = null;

  async loadPositions() {
    this.iframe = document.getElementById('tx_viewpage_iframe');
    if (this.iframe === null) {
      return [];
    }
    this.path = this.getPath();
    this.iframe.addEventListener('load', () => {
      this.stop();
      this.path ??= this.getPath();
    }, { signal: this.controller.signal });

    const response = await new AjaxRequest(this.getAttribute('positions-url')).withQueryArguments({ url: this.iframe.src }).get();
    const columns = new DOMParser().parseFromString(await response.resolve(), 'text/html');
    this.positions = this.getPositions(columns).map(position => {
      // Closing the form leads back to this module
      const url = new URL(position.url, window.location.origin);
      url.searchParams.set('returnUrl', window.location.pathname + window.location.search);
      return { ...position, url: url.pathname + url.search, uid: position.zone.closest(Selectors.element).dataset.uid };
    });
    return this.positions;
  }

  getPositions(root = null) {
    return root === null ? this.positions : super.getPositions(root);
  }

  /** Document of the website, or null if it has another domain than the backend */
  getPage() {
    try {
      return this.iframe.contentDocument;
    } catch {
      return null;
    }
  }

  getPath() {
    const page = this.getPage();
    return page && page.URL !== 'about:blank' ? page.location.pathname : null;
  }

  /** The user can follow the links of the page */
  canStart() {
    if (this.path === null || this.path === this.getPath()) {
      return true;
    }
    Notification.info(this.labels['palette.title'], this.labels['preview.otherPage']);
    return false;
  }

  openZones(positions) {
    this.overlay = this.createElement('div', 'w3c-pagebuilder-overlay');
    const tray = this.createElement('div', 'w3c-pagebuilder-tray');

    const columns = new Map();
    positions.forEach((position, index) => {
      const key = this.getColumnKey(position.column);
      columns.set(key, [...columns.get(key) ?? [], { ...position, index }]);
    });
    const places = [...columns.values()].flatMap(columnPositions => this.getPlaces(columnPositions));
    // Same order as in the page, for the keyboard and to place zones that are close to each other
    places.sort((a, b) => (a.anchor ? a.index : -1) - (b.anchor ? b.index : -1));
    const zones = new Map(places.map(place => {
      const zone = this.createElement('div', '');
      (place.anchor ? this.overlay : tray).append(zone);
      return [zone, place];
    }));
    if (tray.hasChildNodes()) {
      this.overlay.prepend(tray);
    }

    this.registerOverlayEvents();
    this.iframe.after(this.overlay);
    this.placeOverlay();
    this.placeZones(zones);
    const update = () => {
      if (this.overlay?.isConnected) {
        this.scrollWhileDragging();
        this.placeOverlay();
        this.placeZones(this.zones);
        requestAnimationFrame(update);
      }
    };
    requestAnimationFrame(update);
    return zones;
  }

  /** Positions of a column that can be offered, with their anchor in the page */
  getPlaces(columnPositions) {
    const isNested = this.getContainerUid(columnPositions[0].column) !== undefined;
    const columnName = this.getColumnName(columnPositions);
    // Columns in containers can be too narrow for more than their name
    const names = isNested ? { columnName, shortLabel: columnName } : {};
    const visible = columnPositions
      .map(position => ({ ...position, ...names, anchor: this.findAnchor(position.uid) }))
      .filter(({ anchor }) => anchor !== null);
    if (visible.length === 0) {
      // Nothing of this column is visible in the page: only offer its end
      const anchor = this.findEmptyColumn(columnPositions[0].column);
      return [{ ...columnPositions.at(-1), ...(anchor ? names : {}), columnName, anchor, empty: true }];
    }
    visible.forEach((position, index) => {
      position.nextAnchor = visible[index + 1]?.anchor;
    });
    const first = columnPositions.find(({ uid }) => uid === undefined);
    return first ? [{ ...visible[0], ...first, before: true }, ...visible] : visible;
  }

  closeZones() {
    this.overlay?.remove();
    this.overlay = null;
    this.pointerY = null;
  }

  /**
   * The header and the content of a column are separate elements in the page module.
   * Columns in a content element (containers) can have the same number as those of the page.
   */
  getColumnKey(column) {
    return `${this.getContainerUid(column) ?? ''}:${column.dataset.colpos}`;
  }

  getContainerUid(column) {
    return column.parentElement.closest(`${Selectors.element}[data-uid]`)?.dataset.uid;
  }

  /** Only the containers of this extension mark their columns in the page */
  findEmptyColumn(column) {
    const name = `${this.getContainerUid(column)}-${column.dataset.colpos}`;
    return this.getPage()?.querySelector(`[data-w3c-pagebuilder-column~="${name}"]`) ?? null;
  }

  getColumnName(columnPositions) {
    const title = columnPositions
      .map(({ column }) => column.querySelector('.t3-page-column-title')?.firstChild?.textContent.trim())
      .find(Boolean);
    return this.label('position.column', title ?? columnPositions[0].column.dataset.colpos);
  }

  findAnchor(uid) {
    const element = uid ? this.getPage()?.getElementById(`c${uid}`) : null;
    if (!element || element.getClientRects().length === 0) {
      return null;
    }
    // Translations: the anchor is an empty link in the element
    return this.isEmptyLink(element) && /^c\d+$/.test(element.parentElement.id) ? element.parentElement : element;
  }

  isEmptyLink(element) {
    return element.localName === 'a' && element.childNodes.length === 0;
  }

  /** Middle of the drop zone, relative to the visible part of the page */
  getPlace({ anchor, nextAnchor, before, empty }) {
    const rect = anchor.getBoundingClientRect();
    if (empty) {
      return { left: rect.left, width: rect.width, y: rect.top + ZONE_HEIGHT / 2 };
    }
    if (!this.isEmptyLink(anchor)) {
      return { left: rect.left, width: rect.width, y: before ? rect.top : rect.bottom };
    }
    // Elements without frame only have a link in front of them
    const parent = anchor.parentElement.getBoundingClientRect();
    const end = nextAnchor?.getBoundingClientRect().top ?? parent.bottom;
    return { left: parent.left, width: parent.width, y: before ? rect.top : end };
  }

  /** Exactly above the iframe, without the toolbar of the module */
  placeOverlay() {
    const { offsetTop, offsetLeft, offsetWidth, offsetHeight } = this.iframe;
    Object.assign(this.overlay.style, {
      top: `${offsetTop}px`,
      left: `${offsetLeft}px`,
      width: `${offsetWidth}px`,
      height: `${offsetHeight}px`,
    });
  }

  placeZones(zones) {
    const root = this.getPage()?.documentElement;
    if (!root) {
      return;
    }
    const scrollTop = this.iframe.contentWindow.scrollY;
    const pageHeight = Math.max(root.scrollHeight, this.iframe.clientHeight);
    const placed = [];
    const findOverlap = (zone, others) => others.find(other => other !== zone
      && Math.abs(other.top - zone.top) < ZONE_HEIGHT
      && other.left < zone.left + zone.width
      && zone.left < other.left + other.width);
    zones.forEach((position, element) => {
      if (!position.anchor) {
        return;
      }
      const place = this.getPlace(position);
      const width = Math.min(Math.max(place.width, ZONE_MIN_WIDTH), this.iframe.clientWidth);
      const left = Math.max(0, Math.min(place.left, this.iframe.clientWidth - width));
      const zone = { element, width, left, top: Math.max(0, place.y + scrollTop - ZONE_HEIGHT / 2) };
      let other;
      while ((other = findOverlap(zone, placed))) {
        zone.top = other.top + ZONE_HEIGHT;
      }
      placed.push(zone);
    });
    // Zones below the end of the page could not be reached: move them up
    placed.reverse().forEach((zone, index) => {
      if (zone.top > pageHeight - ZONE_HEIGHT) {
        zone.top = pageHeight - ZONE_HEIGHT;
      }
      let other;
      while ((other = findOverlap(zone, placed.slice(0, index)))) {
        zone.top = other.top - ZONE_HEIGHT;
      }
    });
    placed.forEach(({ element, width, left, top }) => {
      element.style.width = `${width}px`;
      element.style.transform = `translate(${left}px, ${top - scrollTop}px)`;
    });
  }

  registerOverlayEvents() {
    this.overlay.addEventListener('wheel', event => {
      if (this.getPage() && !event.target.closest('.w3c-pagebuilder-tray')) {
        event.preventDefault();
        this.scrollPage(event.deltaY);
      }
    }, { passive: false });
    this.overlay.addEventListener('dragover', event => {
      this.pointerY = event.clientY;
      if (this.getActiveZone(event)) {
        event.preventDefault();
        event.dataTransfer.dropEffect = 'copy';
      }
    });
    this.overlay.addEventListener('dragenter', event => {
      const zone = this.getActiveZone(event);
      zone?.classList.add('t3-page-ce-dropzone-possible');
      if (zone) {
        event.preventDefault();
      }
    });
    this.overlay.addEventListener('dragleave', event => {
      this.getActiveZone(event)?.classList.remove('t3-page-ce-dropzone-possible');
      if (!this.overlay?.contains(event.relatedTarget)) {
        this.pointerY = null;
      }
    });
  }

  scrollPage(distance) {
    this.iframe.contentWindow.scrollBy({ top: distance, behavior: 'instant' });
  }

  /** Near the upper or lower edge of the visible part of the page */
  scrollWhileDragging() {
    if (this.pointerY === null || !this.getPage()) {
      return;
    }
    const { top, bottom } = this.overlay.getBoundingClientRect();
    if (this.pointerY < Math.max(top, 0) + SCROLL_MARGIN) {
      this.scrollPage(-SCROLL_STEP);
    } else if (this.pointerY > Math.min(bottom, window.innerHeight) - SCROLL_MARGIN) {
      this.scrollPage(SCROLL_STEP);
    }
  }

  focusZone(zone) {
    if (this.zones.get(zone).anchor) {
      const { top, height } = this.overlay.getBoundingClientRect();
      this.scrollPage(zone.getBoundingClientRect().top - top - height / 2);
      this.placeZones(this.zones);
    }
    zone.focus();
  }
}

if (!customElements.get('w3c-pagebuilder-preview')) {
  customElements.define('w3c-pagebuilder-preview', PreviewPalette);
}
