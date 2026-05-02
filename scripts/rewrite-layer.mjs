/**
 * Rewrites resources/css/app.css — replaces @layer components with token-based CSS.
 * Run from project root: node scripts/rewrite-layer.mjs
 */
import fs from "fs";
import path from "path";
import { fileURLToPath } from "url";

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const APP = path.join(__dirname, "..", "resources", "css", "app.css");

const HEADER = `:root {
  /* === COLORS: BASE === */
  --c-page-bg:          #f9fafb;
  --c-surface:          #ffffff;
  --c-border:           #e5e7eb;
  --c-border-hover:     #d1d5db;

  /* === COLORS: TEXT === */
  --c-text-primary:     #111827;
  --c-text-muted:       #6b7280;
  --c-text-hint:        #9ca3af;
  --c-text-inverse:     #ffffff;

  /* === COLORS: BRAND (teal) === */
  --c-primary:          #0d9488;
  --c-primary-hover:    #0f766e;
  --c-primary-light:    #f0fdfa;
  --c-primary-border:   #99f6e4;
  --c-primary-text:     #0f766e;

  /* === COLORS: SEMANTIC === */
  --c-success:          #057a55;
  --c-success-bg:       #f0fdf4;
  --c-success-border:   #bbf7d0;
  --c-success-text:     #065f46;

  --c-warning:          #d97706;
  --c-warning-bg:       #fffbeb;
  --c-warning-border:   #fde68a;
  --c-warning-text:     #92400e;

  --c-danger:           #dc2626;
  --c-danger-bg:        #fef2f2;
  --c-danger-border:    #fecaca;
  --c-danger-text:      #991b1b;

  --c-info:             #0369a1;
  --c-info-bg:          #f0f9ff;
  --c-info-border:      #bae6fd;
  --c-info-text:        #075985;

  /* === COLORS: UTILITY === */
  --c-row-hover:        #f3f4f6;
  --c-thead-bg:         #f9fafb;
  --c-nav-hover-bg:     #f3f4f6;
  --c-nav-active-bg:    #f0fdfa;
  --c-nav-active-text:  #0d9488;

  /* === TYPOGRAPHY === */
  --font-base:          "Inter", system-ui, -apple-system, sans-serif;
  --text-xs:            11px;
  --text-sm:            12px;
  --text-base:          14px;
  --text-md:            15px;
  --text-lg:            18px;
  --text-xl:            22px;
  --text-2xl:           26px;
  --text-3xl:           30px;
  --text-4xl:           36px;
  --text-5xl:           48px;
  --text-13:            13px;
  --fw-normal:          400;
  --fw-medium:          500;
  --fw-semibold:        600;
  --fw-bold:            700;
  --lh-base:            1.6;

  /* === SPACING === */
  --sp-0:   0px;
  --sp-0-5: 2px;
  --sp-1:   4px;
  --sp-1-5: 6px;
  --sp-2:   8px;
  --sp-2-5: 10px;
  --sp-3:   12px;
  --sp-3-5: 14px;
  --sp-4:   16px;
  --sp-5:   20px;
  --sp-6:   24px;
  --sp-7:   28px;
  --sp-8:   32px;
  --sp-9:   36px;
  --sp-10:  40px;
  --sp-11:  44px;
  --sp-12:  48px;
  --sp-14:  56px;
  --sp-16:  64px;
  --sp-20:  80px;
  --sp-24:  96px;
  --sp-40:  160px;
  --sp-64:  256px;

  /* === RADIUS === */
  --r-sm:   6px;
  --r-md:   8px;
  --r-lg:   12px;
  --r-xl:   16px;
  --r-pill: 9999px;

  /* === SHADOWS === */
  --shadow-sm:    0 1px 2px rgba(0, 0, 0, 0.05);
  --shadow-card:  0 1px 3px rgba(0, 0, 0, 0.08);
  --shadow-focus: 0 0 0 3px rgba(13, 148, 136, 0.20);
  --shadow-toast: 0 4px 16px rgba(0, 0, 0, 0.10);

  /* === LAYOUT === */
  --sidebar-width:   256px;
  --navbar-height:   56px;
  --content-padding: var(--sp-6);

  --min-h-260: 260px;
  --min-h-320: 320px;
  --min-h-360: 360px;
  --min-w-220: 220px;
  --min-w-720: 720px;
  --w-520:     520px;
  --chart-h:   220px;
}

@tailwind base;
@tailwind components;
@tailwind utilities;

`;

const BP = { sm: "640px", md: "768px", lg: "1024px" };

function findClose(s, openIdx) {
  let d = 0;
  for (let k = openIdx; k < s.length; k++) {
    if (s[k] === "{") d++;
    else if (s[k] === "}") {
      d--;
      if (d === 0) return k;
    }
  }
  return -1;
}

function extractLayer(src) {
  const m = "@layer components {";
  const i = src.indexOf(m);
  if (i < 0) throw new Error("No @layer components");
  const a = i + m.length;
  const close = findClose(src, a - 1);
  return { inner: src.slice(a, close), tail: src.slice(close + 1) };
}

const SPV = (n) =>
  ({
    0: "var(--sp-0)",
    0.5: "var(--sp-0-5)",
    1: "var(--sp-1)",
    1.5: "var(--sp-1-5)",
    2: "var(--sp-2)",
    2.5: "var(--sp-2-5)",
    3: "var(--sp-3)",
    3.5: "var(--sp-3-5)",
    4: "var(--sp-4)",
    5: "var(--sp-5)",
    6: "var(--sp-6)",
    7: "var(--sp-7)",
    8: "var(--sp-8)",
    9: "var(--sp-9)",
    10: "var(--sp-10)",
    11: "var(--sp-11)",
    12: "var(--sp-12)",
    14: "var(--sp-14)",
    16: "var(--sp-16)",
    20: "var(--sp-20)",
    24: "var(--sp-24)",
  }[Number(n)]);

function spacingDecl(tok) {
  const mm = tok.match(/^(p|px|py|pt|pb|pl|pr|m|mx|my|mt|mb|ml|mr|gap)-(\d+(?:\.\d+)?)$/);
  if (!mm) return null;
  const [, k, num] = mm;
  const v = SPV(num);
  if (!v) return null;
  const map = {
    p: [`padding: ${v}`],
    px: [`padding-left: ${v}`, `padding-right: ${v}`],
    py: [`padding-top: ${v}`, `padding-bottom: ${v}`],
    pt: [`padding-top: ${v}`],
    pb: [`padding-bottom: ${v}`],
    pl: [`padding-left: ${v}`],
    pr: [`padding-right: ${v}`],
    m: [`margin: ${v}`],
    mx: [`margin-left: ${v}`, `margin-right: ${v}`],
    my: [`margin-top: ${v}`, `margin-bottom: ${v}`],
    mt: [`margin-top: ${v}`],
    mb: [`margin-bottom: ${v}`],
    ml: [`margin-left: ${v}`],
    mr: [`margin-right: ${v}`],
    gap: [`gap: ${v}`],
  };
  return map[k];
}

const T = {
  flex: ["display: flex"],
  "inline-flex": ["display: inline-flex"],
  grid: ["display: grid"],
  block: ["display: block"],
  "inline-block": ["display: inline-block"],
  hidden: ["display: none"],
  relative: ["position: relative"],
  absolute: ["position: absolute"],
  fixed: ["position: fixed"],
  "inset-0": ["inset: 0"],
  "top-0.5": ["top: var(--sp-0-5)"],
  "top-1": ["top: var(--sp-1)"],
  "top-1/2": ["top: 50%"],
  "left-0": ["left: 0"],
  "left-0.5": ["left: var(--sp-0-5)"],
  "left-1": ["left: var(--sp-1)"],
  "left-3": ["left: var(--sp-3)"],
  "right-4": ["right: var(--sp-4)"],
  "bottom-4": ["bottom: var(--sp-4)"],
  "flex-1": ["flex: 1 1 0%"],
  "flex-col": ["flex-direction: column"],
  "flex-row": ["flex-direction: row"],
  "flex-wrap": ["flex-wrap: wrap"],
  "items-center": ["align-items: center"],
  "items-start": ["align-items: flex-start"],
  "items-end": ["align-items: flex-end"],
  "justify-center": ["justify-content: center"],
  "justify-between": ["justify-content: space-between"],
  "justify-end": ["justify-content: flex-end"],
  "shrink-0": ["flex-shrink: 0"],
  truncate: ["overflow: hidden", "text-overflow: ellipsis", "white-space: nowrap"],
  "overflow-hidden": ["overflow: hidden"],
  "overflow-x-auto": ["overflow-x: auto"],
  "overflow-y-auto": ["overflow-y: auto"],
  "text-left": ["text-align: left"],
  "text-center": ["text-align: center"],
  "text-right": ["text-align: right"],
  uppercase: ["text-transform: uppercase"],
  "whitespace-nowrap": ["white-space: nowrap"],
  "align-middle": ["vertical-align: middle"],
  "pointer-events-none": ["pointer-events: none"],
  "cursor-pointer": ["cursor: pointer"],
  "cursor-not-allowed": ["cursor: not-allowed"],
  "outline-none": ["outline: 2px solid transparent", "outline-offset: 2px"],
  "object-cover": ["object-fit: cover"],
  "list-disc": ["list-style-type: disc"],
  "border-separate": ["border-collapse: separate"],
  "border-spacing-0": ["border-spacing: 0"],
  antialiased: ["-webkit-font-smoothing: antialiased", "-moz-osx-font-smoothing: grayscale"],
  "bg-no-repeat": ["background-repeat: no-repeat"],
  "bg-center": ["background-position: center"],
  "sr-only": [
    "position: absolute",
    "width: 1px",
    "height: 1px",
    "padding: 0",
    "margin: -1px",
    "overflow: hidden",
    "clip: rect(0, 0, 0, 0)",
    "white-space: nowrap",
    "border-width: 0",
  ],
  border: ["border-width: 1px"],
  "border-0": ["border-width: 0"],
  "border-t": ["border-top-width: 1px"],
  "border-b": ["border-bottom-width: 1px"],
  "border-r": ["border-right-width: 1px"],
  "border-b-2": ["border-bottom-width: 2px"],
  "border-t-0": ["border-top-width: 0"],
  "divide-y": ["--tw-divide-y-reverse: 0"],
  "min-w-0": ["min-width: 0"],
  "min-w-full": ["min-width: 100%"],
  "min-w-28": ["min-width: 7rem"],
  "min-w-[220px]": ["min-width: var(--min-w-220)"],
  "min-w-[720px]": ["min-width: var(--min-w-720)"],
  "min-h-screen": ["min-height: 100vh"],
  "min-h-[260px]": ["min-height: var(--min-h-260)"],
  "min-h-[320px]": ["min-height: var(--min-h-320)"],
  "min-h-[360px]": ["min-height: var(--min-h-360)"],
  "w-full": ["width: 100%"],
  "h-full": ["height: 100%"],
  "w-0": ["width: 0"],
  "h-0": ["height: 0"],
  "w-px": ["width: 1px"],
  "h-px": ["height: 1px"],
  "w-1": ["width: var(--sp-1)"],
  "w-1.5": ["width: var(--sp-1-5)"],
  "w-2": ["width: var(--sp-2)"],
  "w-4": ["width: var(--sp-4)"],
  "w-5": ["width: var(--sp-5)"],
  "w-6": ["width: var(--sp-6)"],
  "w-7": ["width: var(--sp-7)"],
  "w-8": ["width: var(--sp-8)"],
  "w-9": ["width: var(--sp-9)"],
  "w-10": ["width: var(--sp-10)"],
  "w-11": ["width: var(--sp-11)"],
  "w-14": ["width: var(--sp-14)"],
  "w-16": ["width: var(--sp-16)"],
  "w-20": ["width: var(--sp-20)"],
  "w-40": ["width: var(--sp-40)"],
  "w-64": ["width: var(--sp-64)"],
  "w-72": ["width: 18rem"],
  "w-[calc(100%-3rem)]": ["width: calc(100% - var(--sp-12))"],
  "w-[520px]": ["width: var(--w-520)"],
  "h-1": ["height: var(--sp-1)"],
  "h-1.5": ["height: var(--sp-1-5)"],
  "h-2": ["height: var(--sp-2)"],
  "h-3": ["height: var(--sp-3)"],
  "h-4": ["height: var(--sp-4)"],
  "h-5": ["height: var(--sp-5)"],
  "h-6": ["height: var(--sp-6)"],
  "h-7": ["height: var(--sp-7)"],
  "h-8": ["height: var(--sp-8)"],
  "h-9": ["height: var(--sp-9)"],
  "h-10": ["height: var(--sp-10)"],
  "h-11": ["height: var(--sp-11)"],
  "h-14": ["height: var(--sp-14)"],
  "h-16": ["height: var(--sp-16)"],
  "h-24": ["height: var(--sp-24)"],
  "h-40": ["height: var(--sp-40)"],
  rounded: ["border-radius: var(--r-sm)"],
  "rounded-md": ["border-radius: var(--r-md)"],
  "rounded-lg": ["border-radius: var(--r-lg)"],
  "rounded-xl": ["border-radius: var(--r-xl)"],
  "rounded-2xl": ["border-radius: var(--r-xl)"],
  "rounded-full": ["border-radius: var(--r-pill)"],
  "rounded-r": ["border-top-right-radius: var(--r-md)", "border-bottom-right-radius: var(--r-md)"],
  "max-w-full": ["max-width: 100%"],
  "max-w-md": ["max-width: 28rem"],
  "max-w-xl": ["max-width: 36rem"],
  "max-w-2xl": ["max-width: 42rem"],
  "max-w-5xl": ["max-width: 64rem"],
  "max-w-7xl": ["max-width: 80rem"],
  "mx-auto": ["margin-left: auto", "margin-right: auto"],
  "mt-auto": ["margin-top: auto"],
  "ml-auto": ["margin-left: auto"],
  "ml-64": ["margin-left: var(--sidebar-width)"],
  "inset-y-0": ["top: 0", "bottom: 0"],
  "grid-cols-1": ["grid-template-columns: repeat(1, minmax(0, 1fr))"],
  "grid-cols-2": ["grid-template-columns: repeat(2, minmax(0, 1fr))"],
  "grid-cols-3": ["grid-template-columns: repeat(3, minmax(0, 1fr))"],
  "col-span-1": ["grid-column: span 1 / span 1"],
  "col-span-2": ["grid-column: span 2 / span 2"],
  "col-span-3": ["grid-column: span 3 / span 3"],
  "col-span-9": ["grid-column: span 9 / span 9"],
  "grid-cols-4": ["grid-template-columns: repeat(4, minmax(0, 1fr))"],
  "grid-cols-12": ["grid-template-columns: repeat(12, minmax(0, 1fr))"],
  "grid-cols-[240px_1fr]": ["grid-template-columns: 240px 1fr"],
  "grid-cols-[1fr_1fr_1.2fr]": ["grid-template-columns: 1fr 1fr 1.2fr"],
  "grid-cols-[1.1fr_0.9fr]": ["grid-template-columns: 1.1fr 0.9fr"],
  "grid-cols-[1.05fr_0.95fr]": ["grid-template-columns: 1.05fr 0.95fr"],
  "grid-cols-[1fr_160px_120px]": ["grid-template-columns: 1fr 160px 120px"],
  "text-xs": ["font-size: var(--text-xs)"],
  "text-sm": ["font-size: var(--text-sm)"],
  "text-base": ["font-size: var(--text-base)"],
  "text-lg": ["font-size: var(--text-lg)"],
  "text-xl": ["font-size: var(--text-xl)"],
  "text-2xl": ["font-size: var(--text-2xl)"],
  "text-3xl": ["font-size: var(--text-3xl)"],
  "text-4xl": ["font-size: var(--text-4xl)"],
  "text-5xl": ["font-size: var(--text-5xl)"],
  "text-[11px]": ["font-size: var(--text-xs)"],
  "text-[13px]": ["font-size: var(--text-13)"],
  "font-normal": ["font-weight: var(--fw-normal)"],
  "font-medium": ["font-weight: var(--fw-medium)"],
  "font-semibold": ["font-weight: var(--fw-semibold)"],
  "font-bold": ["font-weight: var(--fw-bold)"],
  "tracking-tight": ["letter-spacing: -0.025em"],
  "tracking-wide": ["letter-spacing: 0.025em"],
  "tracking-wider": ["letter-spacing: 0.05em"],
  "leading-6": ["line-height: 1.5rem"],
  "text-white": ["color: var(--c-text-inverse)"],
  "text-slate-900": ["color: var(--c-text-primary)"],
  "text-slate-800": ["color: var(--c-text-primary)"],
  "text-slate-700": ["color: var(--c-text-primary)"],
  "text-slate-600": ["color: var(--c-text-muted)"],
  "text-slate-500": ["color: var(--c-text-muted)"],
  "text-slate-400": ["color: var(--c-text-hint)"],
  "text-slate-300": ["color: var(--c-text-hint)"],
  "text-slate-200": ["color: var(--c-text-hint)"],
  "text-gray-900": ["color: var(--c-text-primary)"],
  "text-gray-800": ["color: var(--c-text-primary)"],
  "text-gray-700": ["color: var(--c-text-primary)"],
  "text-gray-600": ["color: var(--c-text-muted)"],
  "text-gray-500": ["color: var(--c-text-muted)"],
  "text-gray-400": ["color: var(--c-text-hint)"],
  "text-blue-600": ["color: var(--c-primary-text)"],
  "text-blue-700": ["color: var(--c-primary-text)"],
  "text-indigo-600": ["color: var(--c-primary-text)"],
  "text-indigo-700": ["color: var(--c-primary-text)"],
  "text-purple-700": ["color: var(--c-primary-text)"],
  "text-purple-800": ["color: var(--c-primary-text)"],
  "text-emerald-700": ["color: var(--c-success-text)"],
  "text-green-700": ["color: var(--c-success-text)"],
  "text-amber-700": ["color: var(--c-warning-text)"],
  "text-rose-700": ["color: var(--c-danger-text)"],
  "text-rose-50": ["color: var(--c-danger-bg)"],
  "text-red-500": ["color: var(--c-danger)"],
  "text-[#0F172A]": ["color: var(--c-text-primary)"],
  "text-[#64748B]": ["color: var(--c-text-muted)"],
  "text-[#16344B]": ["color: var(--c-primary-text)"],
  "text-white/70": ["color: color-mix(in srgb, var(--c-text-inverse) 70%, transparent)"],
  "text-white/80": ["color: color-mix(in srgb, var(--c-text-inverse) 80%, transparent)"],
  "text-white/90": ["color: color-mix(in srgb, var(--c-text-inverse) 90%, transparent)"],
  "bg-white": ["background-color: var(--c-surface)"],
  "bg-transparent": ["background-color: transparent"],
  "bg-black": ["background-color: var(--c-text-primary)"],
  "bg-slate-50": ["background-color: var(--c-thead-bg)"],
  "bg-slate-100": ["background-color: var(--c-row-hover)"],
  "bg-slate-200": ["background-color: var(--c-border-hover)"],
  "bg-slate-900": ["background-color: var(--c-text-primary)"],
  "bg-slate-800": ["background-color: var(--c-text-primary)"],
  "bg-slate-800/30": ["background-color: color-mix(in srgb, var(--c-text-primary) 30%, transparent)"],
  "bg-slate-800/50": ["background-color: color-mix(in srgb, var(--c-text-primary) 50%, transparent)"],
  "bg-gray-50": ["background-color: var(--c-row-hover)"],
  "bg-gray-100": ["background-color: var(--c-row-hover)"],
  "bg-gray-200": ["background-color: var(--c-border-hover)"],
  "bg-gray-300": ["background-color: var(--c-border-hover)"],
  "bg-blue-50": ["background-color: var(--c-info-bg)"],
  "bg-blue-100": ["background-color: var(--c-info-bg)"],
  "bg-blue-200": ["background-color: var(--c-info-border)"],
  "bg-blue-600": ["background-color: var(--c-primary)"],
  "bg-indigo-50": ["background-color: var(--c-primary-light)"],
  "bg-indigo-500": ["background-color: var(--c-primary)"],
  "bg-indigo-600": ["background-color: var(--c-primary)"],
  "bg-purple-50": ["background-color: var(--c-primary-light)"],
  "bg-purple-100": ["background-color: var(--c-primary-light)"],
  "bg-purple-500/80": ["background-color: color-mix(in srgb, var(--c-primary) 80%, transparent)"],
  "bg-purple-600": ["background-color: var(--c-primary)"],
  "bg-emerald-50": ["background-color: var(--c-success-bg)"],
  "bg-emerald-100": ["background-color: var(--c-success-bg)"],
  "bg-green-100": ["background-color: var(--c-success-bg)"],
  "bg-amber-50": ["background-color: var(--c-warning-bg)"],
  "bg-rose-100": ["background-color: var(--c-danger-bg)"],
  "bg-rose-200": ["background-color: var(--c-danger-border)"],
  "bg-rose-500": ["background-color: var(--c-danger)"],
  "bg-red-500": ["background-color: var(--c-danger)"],
  "bg-sky-50": ["background-color: var(--c-info-bg)"],
  "bg-sky-100/70": ["background-color: color-mix(in srgb, var(--c-primary-light) 70%, transparent)"],
  "bg-sky-500": ["background-color: var(--c-primary)"],
  "bg-sky-500/15": ["background-color: color-mix(in srgb, var(--c-primary) 15%, transparent)"],
  "bg-white/10": ["background-color: color-mix(in srgb, var(--c-surface) 10%, transparent)"],
  "bg-white/15": ["background-color: color-mix(in srgb, var(--c-surface) 15%, transparent)"],
  "bg-white/60": ["background-color: color-mix(in srgb, var(--c-surface) 60%, transparent)"],
  "bg-white/90": ["background-color: color-mix(in srgb, var(--c-surface) 90%, transparent)"],
  "bg-[#F8FAFC]": ["background-color: var(--c-page-bg)"],
  "bg-[#16344B]": ["background-color: var(--c-primary)"],
  "bg-[#16344B]/10": ["background-color: color-mix(in srgb, var(--c-primary) 10%, transparent)"],
  "bg-[#16344B]/[0.08]": ["background-color: color-mix(in srgb, var(--c-primary) 8%, transparent)"],
  "border-slate-100": ["border-color: var(--c-border)"],
  "border-slate-200": ["border-color: var(--c-border)"],
  "border-slate-200/80": ["border-color: color-mix(in srgb, var(--c-border) 80%, transparent)"],
  "border-slate-300": ["border-color: var(--c-border-hover)"],
  "border-slate-800": ["border-color: var(--c-border)"],
  "border-gray-100": ["border-color: var(--c-border)"],
  "border-gray-200": ["border-color: var(--c-border)"],
  "border-gray-300": ["border-color: var(--c-border-hover)"],
  "border-transparent": ["border-color: transparent"],
  "border-blue-500": ["border-color: var(--c-primary)"],
  "border-blue-600": ["border-color: var(--c-primary)"],
  "border-purple-200": ["border-color: var(--c-primary-border)"],
  "border-[#16344B]": ["border-color: var(--c-primary)"],
  "divide-slate-200": ["--tw-divide-opacity: 1", "border-color: var(--c-border)"],
  "border-dashed": ["border-style: dashed"],
  "shadow-sm": ["box-shadow: var(--shadow-sm)"],
  shadow: ["box-shadow: var(--shadow-card)"],
  "shadow-md": ["box-shadow: var(--shadow-card)"],
  "shadow-lg": ["box-shadow: var(--shadow-card)"],
  "shadow-[inset_0_0_0_1px_rgba(15,23,42,0.04)]": [
    "box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--c-text-primary) 4%, transparent)",
  ],
  "ring-1": ["box-shadow: 0 0 0 1px var(--c-border)"],
  "ring-2": ["box-shadow: 0 0 0 2px var(--c-border)"],
  "ring-white/10": ["box-shadow: 0 0 0 1px color-mix(in srgb, var(--c-text-inverse) 10%, transparent)"],
  "ring-blue-200": ["box-shadow: 0 0 0 1px var(--c-info-border)"],
  "ring-gray-200": ["box-shadow: 0 0 0 1px var(--c-border)"],
  "opacity-60": ["opacity: 0.6"],
  "opacity-70": ["opacity: 0.7"],
  "opacity-80": ["opacity: 0.8"],
  "opacity-90": ["opacity: 0.9"],
  "-mb-3": ["margin-bottom: calc(-1 * var(--sp-3))"],
  "-mb-px": ["margin-bottom: -1px"],
  "-mt-3": ["margin-top: calc(-1 * var(--sp-3))"],
  "-translate-y-1/2": ["transform: translateY(-50%)"],
  "translate-x-4": ["transform: translateX(var(--sp-4))"],
  "translate-x-5": ["transform: translateX(var(--sp-5))"],
  "pl-5": ["padding-left: var(--sp-5)"],
};

const SPACE_Y = {
  "space-y-1": "var(--sp-1)",
  "space-y-2": "var(--sp-2)",
  "space-y-3": "var(--sp-3)",
  "space-y-4": "var(--sp-4)",
  "space-y-5": "var(--sp-5)",
  "space-y-6": "var(--sp-6)",
  "space-y-8": "var(--sp-8)",
};

function declFor(tok) {
  if (T[tok]) return T[tok];
  const sp = spacingDecl(tok);
  if (sp) return sp;
  return null;
}

function expandCustom(sel, names) {
  const s = new Set(names);
  const o = [];
  if (s.has("card")) {
    o.push(
      "background-color: var(--c-surface)",
      "border: 1px solid var(--c-border)",
      "border-radius: var(--r-lg)",
      "box-shadow: var(--shadow-card)",
      "transition-property: background-color, border-color, color, opacity",
      "transition-duration: 150ms",
      "transition-timing-function: ease"
    );
  }
  if (s.has("card-hover")) {
    o.push("&:hover { border-color: var(--c-border-hover); }");
  }
  if (s.has("card-pad-5")) o.push("padding: var(--sp-5)");
  if (s.has("card-pad-6")) o.push("padding: var(--sp-6)");
  if (s.has("section-card")) {
    o.push(
      "border-radius: var(--r-xl)",
      "border: 1px solid var(--c-border)",
      "background-color: var(--c-surface)",
      "padding: var(--sp-6)",
      "box-shadow: var(--shadow-card)",
      `@media (min-width: ${BP.md}) { ${sel.trim()} { padding: var(--sp-8); } }`
    );
  }
  if (s.has("section-card-compact")) {
    o.push(
      "border-radius: var(--r-xl)",
      "border: 1px solid var(--c-border)",
      "background-color: var(--c-surface)",
      "padding: var(--sp-6)",
      "box-shadow: var(--shadow-card)"
    );
  }
  if (s.has("row-between-gap")) {
    o.push(
      "display: flex",
      "align-items: center",
      "justify-content: space-between",
      "gap: var(--sp-4)"
    );
  }
  return o;
}

function convertApplyTokens(selector, applyStr) {
  let tokens = applyStr.trim().split(/\s+/).filter(Boolean);
  const unknown = new Set();
  const custom = [];
  const out = [];
  const hover = [];
  const focus = [];
  const fwithin = [];
  const dis = [];
  const mediaOut = [];

  const hasGradient = tokens.some(
    (t) =>
      t === "bg-gradient-to-br" ||
      t.startsWith("from-") ||
      t.startsWith("to-") ||
      t.includes("gradient")
  );
  if (hasGradient) {
    tokens = tokens.filter(
      (t) => t !== "bg-gradient-to-br" && !t.startsWith("from-") && !t.startsWith("to-")
    );
    out.push("background-color: var(--c-row-hover)");
  }

  for (const raw of tokens) {
    const sm = raw.match(/^(sm|md|lg):(.+)$/);
    if (sm) {
      const [, bp, innerTok] = sm;
      const d = declFor(innerTok);
      const w = BP[bp];
      if (d && w) {
        const decls = d.filter((x) => !x.startsWith("@media")).join("; ");
        if (decls)
          mediaOut.push(`@media (min-width: ${w}) { ${selector.trim()} { ${decls}; } }`);
      } else unknown.add(raw);
      continue;
    }
    if (SPACE_Y[raw]) {
      out.push(
        `& > :not([hidden]) ~ :not([hidden]) { margin-top: ${SPACE_Y[raw]}; }`
      );
      continue;
    }
    if (["card", "card-hover", "card-pad-5", "card-pad-6", "section-card", "section-card-compact", "row-between-gap"].includes(raw)) {
      custom.push(raw);
      continue;
    }
    if (raw === "transition-all" || raw === "transition-colors") {
      out.push(
        "transition-property: background-color, border-color, color, opacity",
        "transition-duration: 150ms",
        "transition-timing-function: ease"
      );
      continue;
    }
    if (raw === "transition-transform") {
      out.push(
        "transition-property: transform",
        "transition-duration: 150ms",
        "transition-timing-function: ease"
      );
      continue;
    }
    if (raw === "duration-200") {
      out.push("transition-duration: 150ms");
      continue;
    }
    if (raw === "backdrop-blur") continue;

    if (raw.startsWith("hover:")) {
      const k = raw.slice(6);
      if (k === "underline") {
        hover.push("text-decoration-line: underline");
        continue;
      }
      if (k === "opacity-90") {
        hover.push("opacity: 0.9");
        continue;
      }
      if (k === "opacity-100") {
        hover.push("opacity: 1");
        continue;
      }
      if (k === "shadow-md" || k === "shadow-lg") {
        hover.push("border-color: var(--c-border-hover)");
        continue;
      }
      if (k === "scale-[1.01]") continue;
      if (k === "bg-slate-800/80") {
        hover.push("background-color: var(--c-nav-hover-bg)");
        continue;
      }
      if (k === "bg-slate-50/80") {
        hover.push("background-color: var(--c-row-hover)");
        continue;
      }
      if (k === "bg-transparent") {
        hover.push("background-color: transparent");
        continue;
      }
      if (k === "bg-white/5") {
        hover.push(
          "background-color: color-mix(in srgb, var(--c-surface) 5%, transparent)"
        );
        continue;
      }
      if (k === "bg-white/20") {
        hover.push(
          "background-color: color-mix(in srgb, var(--c-surface) 20%, transparent)"
        );
        continue;
      }
      if (k === "text-white") {
        hover.push("color: var(--c-text-primary)");
        continue;
      }
      if (k === "text-slate-300") {
        hover.push("color: var(--c-text-muted)");
        continue;
      }
      if (k === "bg-blue-700" || k === "bg-indigo-700") {
        hover.push("background-color: var(--c-primary-hover)");
        continue;
      }
      const d = declFor(k);
      if (d) hover.push(...d.filter((x) => !x.startsWith("@media")));
      else unknown.add(raw);
      continue;
    }
    if (raw.startsWith("focus:")) {
      const k = raw.slice(6);
      if (k.startsWith("ring")) {
        focus.push("box-shadow: var(--shadow-focus)");
        continue;
      }
      if (k.startsWith("border")) {
        focus.push("border-color: var(--c-primary)");
        continue;
      }
      const d = declFor(k);
      if (d) focus.push(...d.filter((x) => !x.startsWith("@media")));
      else unknown.add(raw);
      continue;
    }
    if (raw.startsWith("focus-within:")) {
      const k = raw.slice(13);
      if (k.includes("ring")) {
        fwithin.push("box-shadow: var(--shadow-focus)");
        continue;
      }
      if (k.startsWith("border")) {
        fwithin.push("border-color: var(--c-primary)");
        continue;
      }
      const d = declFor(k);
      if (d) fwithin.push(...d.filter((x) => !x.startsWith("@media")));
      else unknown.add(raw);
      continue;
    }
    if (raw.startsWith("disabled:")) {
      const k = raw.slice(9);
      if (k === "opacity-50") {
        dis.push("opacity: 0.5");
        continue;
      }
      const d = declFor(k);
      if (d) dis.push(...d.filter((x) => !x.startsWith("@media")));
      else unknown.add(raw);
      continue;
    }
    if (raw.startsWith("placeholder:")) {
      const k = raw.slice(12);
      if (k === "text-gray-400" || k === "text-slate-400") {
        out.push("&::placeholder { color: var(--c-text-hint); opacity: 1; }");
      } else unknown.add(raw);
      continue;
    }

    const d = declFor(raw);
    if (d) {
      for (const line of d) {
        if (line.startsWith("&:") || line.startsWith("> ")) out.push(line);
        else if (line.startsWith("@media")) out.push(line);
        else out.push(line);
      }
    } else unknown.add(raw);
  }

  expandCustom(selector, custom).forEach((x) => out.push(x));

  const lines = [];
  const emit = (s) => lines.push("    " + s);

  for (const x of out) {
    if (x.startsWith("@media")) emit(x);
    else if (x.includes("{")) emit(x);
    else if (x.startsWith("&")) emit(x);
    else emit(x + (x.endsWith(";") ? "" : ";"));
  }

  if (hover.length) emit(`&:hover { ${hover.map((x) => x + ";").join(" ")} }`);
  if (focus.length) emit(`&:focus { ${focus.map((x) => x + ";").join(" ")} }`);
  if (fwithin.length)
    emit(`&:focus-within { ${fwithin.map((x) => x + ";").join(" ")} }`);
  if (dis.length) emit(`&:disabled { ${dis.map((x) => x + ";").join(" ")} }`);

  for (const m of mediaOut) emit(m);

  return { lines, unknown };
}

function processBody(selector, body) {
  const lines = body.split("\n");
  const out = [];
  const unk = new Set();
  for (const line of lines) {
    const m = line.match(/^(\s*)@apply\s+(.+?);\s*$/);
    if (m) {
      const { lines: L, unknown } = convertApplyTokens(selector, m[2]);
      unknown.forEach((u) => unk.add(u));
      out.push(...L);
    } else {
      out.push(line);
    }
  }
  return { text: out.join("\n"), unk };
}

function fixPlainCssLine(line) {
  if (/url\s*\(/i.test(line)) return line;
  return line
    .replace(/rgba\(255,\s*255,\s*255,\s*0\.22\)/g, "var(--c-border-hover)")
    .replace(/rgba\(255,\s*255,\s*255,\s*0\.2\)/g, "var(--c-border-hover)")
    .replace(/rgba\(255,\s*255,\s*255,\s*0\.35\)/g, "var(--c-border-hover)")
    .replace(/border-radius:\s*10px/g, "border-radius: var(--r-pill)")
    .replace(/border-radius:\s*12px/g, "border-radius: var(--r-lg)")
    .replace(/border-radius:\s*9999px/g, "border-radius: var(--r-pill)");
}

function postProcessRuleBody(text) {
  return text
    .split("\n")
    .map((ln) => fixPlainCssLine(ln))
    .join("\n");
}

function parseBlocks(inner) {
  const blocks = [];
  let i = 0;
  const n = inner.length;
  while (i < n) {
    while (i < n && /\s/.test(inner[i])) i++;
    if (i >= n) break;
    if (inner.startsWith("/*", i)) {
      const e = inner.indexOf("*/", i + 2);
      blocks.push({ t: "raw", s: inner.slice(i, e + 2) });
      i = e + 2;
      continue;
    }
    if (inner[i] === "@") {
      const b = inner.indexOf("{", i);
      const e = findClose(inner, b);
      blocks.push({ t: "raw", s: inner.slice(i, e + 1) });
      i = e + 1;
      continue;
    }
    const b = inner.indexOf("{", i);
    const sel = inner.slice(i, b).trim();
    const e = findClose(inner, b);
    const body = inner.slice(b + 1, e);
    blocks.push({ t: "rule", sel, body });
    i = e + 1;
  }
  return blocks;
}

function main() {
  const src = fs.readFileSync(APP, "utf8");
  const { inner, tail } = extractLayer(src);
  const blocks = parseBlocks(inner).filter((b) => b.t !== "rule" || b.sel !== ":root");
  const allUnk = new Set();
  const parts = blocks.map((b) => {
    if (b.t === "raw") return b.s;
    const { text, unk } = processBody(b.sel, b.body);
    unk.forEach((u) => allUnk.add(u));
    const cleaned = postProcessRuleBody(text);
    return `  ${b.sel} {\n${cleaned}\n  }`;
  });
  let innerOut = parts.join("\n\n");

  innerOut = innerOut.replace(/background:\s*linear-gradient\([^)]*\)/gi, "background: var(--c-primary)");
  innerOut = innerOut.replace(/backdrop-filter:\s*[^;]+;/g, "");
  innerOut = innerOut.replace(/\btransform:\s*translateX\([^)]+\)\s*scale[^;]+;/g, "");
  innerOut = innerOut.replace(/box-shadow:\s*0\s+6px\s+22px[^;]+;/g, "box-shadow: var(--shadow-card)");
  innerOut = innerOut.replace(/box-shadow:\s*0\s+10px\s+30px[^;]+;/g, "box-shadow: var(--shadow-card)");
  innerOut = innerOut.replace(/box-shadow:\s*0\s+18px\s+40px[^;]+;/g, "box-shadow: var(--shadow-card)");
  innerOut = innerOut.replace(
    /box-shadow:\s*0\s+15px\s+40px[^;]+;/g,
    "box-shadow: var(--shadow-toast);"
  );

  const out = `${HEADER}@layer components {\n${innerOut}\n}\n${tail.replace(/^\n+/, "\n")}`;
  fs.writeFileSync(APP, out, "utf8");
  if (allUnk.size) {
    console.error("Unknown tokens:", [...allUnk].sort().join(", "));
  }
  console.log("Done. Unknown count:", allUnk.size);
}

main();
