import "@testing-library/jest-dom/vitest";

// jsdom does not implement scrolling; the booking wizard uses it after success.
if (typeof window !== "undefined") {
  window.scrollTo = () => {};
  if (!window.HTMLElement.prototype.scrollIntoView) {
    window.HTMLElement.prototype.scrollIntoView = () => {};
  }
}
