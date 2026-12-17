/**
 * tad_themes 對比度提示（AAA 7:1）
 *
 * 取代 tadtools contrastRatio.js 的顯示邏輯：本檔在設定表單樣板尾端載入，
 * 覆寫全域 ContrastRatio()／setupContrastRatioPairs()／updateAllContrastRatios()，
 * 既有 onchange 呼叫與配對清單維持相容。
 *
 * 配對方式（依序）：
 * 1. 掃描頁面上 id 以 _contrast 結尾的 span，去掉後綴即為本身顏色欄位 id。
 * 2. 對方顏色取 span 或欄位的 data-contrast-bg 屬性（值為對方欄位 id）。
 * 3. 無 data-contrast-bg 時，用 setupContrastRatioPairs() 傳入的配對清單 fallback。
 * 因此 config2 自訂顏色欄位只要輸出 <span id="欄位id_contrast"> 並在
 * data-contrast-bg 指定對方欄位，即可自動計算，不需寫死 school2022 欄位清單。
 */
(function () {
    'use strict';

    var AAA_RATIO = 7;
    var AA_RATIO = 4.5;
    var fallbackPairs = {}; // displayId -> {color1, color2}
    var bound = false;

    function text(key, fallback) {
        var t = window.TadThemesContrastText || {};
        return t[key] || fallback;
    }

    // 將各種顏色寫法正規化為 [r, g, b]（0-255）；無法判讀或 transparent 回傳 null
    function parseColor(value) {
        if (value === null || value === undefined) {
            return null;
        }
        value = String(value).trim().toLowerCase();
        if (!value || value === 'transparent') {
            return null;
        }
        var m = value.match(/^#([0-9a-f]{3,8})$/);
        if (m) {
            var hex = m[1];
            if (hex.length === 3 || hex.length === 4) {
                hex = hex.split('').map(function (c) { return c + c; }).join('');
            }
            if (hex.length === 6 || hex.length === 8) {
                var r = parseInt(hex.substr(0, 2), 16);
                var g = parseInt(hex.substr(2, 2), 16);
                var b = parseInt(hex.substr(4, 2), 16);
                if (hex.length === 8) {
                    var a = parseInt(hex.substr(6, 2), 16) / 255;
                    r = Math.round(r * a + 255 * (1 - a));
                    g = Math.round(g * a + 255 * (1 - a));
                    b = Math.round(b * a + 255 * (1 - a));
                }
                return [r, g, b];
            }
            return null;
        }
        m = value.match(/^rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)(?:[\s,\/]+([\d.]+%?))?\s*\)$/);
        if (m) {
            var alpha = 1;
            if (m[4] !== undefined) {
                alpha = m[4].indexOf('%') > -1 ? parseFloat(m[4]) / 100 : parseFloat(m[4]);
            }
            if (alpha <= 0) {
                return null;
            }
            return [1, 2, 3].map(function (i) {
                var v = parseFloat(m[i]);
                if (String(m[i]).indexOf('%') > -1) {
                    v = v * 255 / 100;
                }
                return Math.round(v * alpha + 255 * (1 - alpha));
            });
        }
        // 色名、hsl() 等交給瀏覽器正規化
        try {
            var ctx = parseColor._ctx || (parseColor._ctx = document.createElement('canvas').getContext('2d'));
            ctx.fillStyle = '#000000';
            ctx.fillStyle = value;
            if (ctx.fillStyle === '#000000' && value !== 'black' && value !== '#000' && value !== '#000000') {
                return null;
            }
            return parseColor(ctx.fillStyle);
        } catch (e) {
            return null;
        }
    }

    function luminance(rgb) {
        var f = function (v) {
            v = v / 255;
            return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
        };
        return 0.2126 * f(rgb[0]) + 0.7152 * f(rgb[1]) + 0.0722 * f(rgb[2]);
    }

    function ratioOf(colorA, colorB) {
        var a = parseColor(colorA);
        var b = parseColor(colorB);
        if (!a || !b) {
            return null;
        }
        var la = luminance(a);
        var lb = luminance(b);
        var light = Math.max(la, lb);
        var dark = Math.min(la, lb);
        return (light + 0.05) / (dark + 0.05);
    }

    function fieldValue(id) {
        if (!id) {
            return null;
        }
        var el = document.getElementById(id);
        return el ? el.value : null;
    }

    function render(displayEl, ratio) {
        if (!displayEl) {
            return;
        }
        if (ratio === null) {
            displayEl.textContent = '';
            displayEl.removeAttribute('title');
            return;
        }
        var ratioText = ratio.toFixed(2) + ':1';
        if (ratio >= AAA_RATIO) {
            displayEl.textContent = ratioText + ' ' + text('aaa', 'AAA');
            displayEl.style.color = '#14532d';
        } else if (ratio >= AA_RATIO) {
            displayEl.textContent = ratioText + ' ' + text('aa', 'AA');
            displayEl.style.color = '#0c4a6e';
        } else {
            displayEl.textContent = ratioText;
            displayEl.style.color = '#b91c1c';
        }
        displayEl.style.fontWeight = '600';
        displayEl.title = text('ratio', 'Contrast ratio') + ' ' + ratioText + ' (AA >= 4.5:1, AAA >= 7:1)';
    }

    // 與 tadtools 簽名相容：ContrastRatio(顯示元素id, 對方欄位id, 本身欄位id)
    function ContrastRatio(displayId, otherId, ownId) {
        var displayEl = document.getElementById(displayId);
        if (!displayEl) {
            return;
        }
        if (!ownId) {
            ownId = displayId.replace(/_contrast$/, '');
        }
        if (!otherId) {
            otherId = displayEl.getAttribute('data-contrast-bg');
        }
        if (!otherId && fallbackPairs[displayId]) {
            var pair = fallbackPairs[displayId];
            otherId = (pair.color1 === ownId) ? pair.color2 : pair.color1;
        }
        render(displayEl, ratioOf(fieldValue(ownId), fieldValue(otherId)));
    }

    function updateAllContrastRatios() {
        var spans = document.querySelectorAll('[id$="_contrast"]');
        Array.prototype.forEach.call(spans, function (span) {
            ContrastRatio(span.id);
        });
    }

    function setupContrastRatioPairs(pairs) {
        (pairs || []).forEach(function (pair) {
            if (pair && pair.display) {
                fallbackPairs[pair.display] = pair;
            }
        });
        if (!bound) {
            bound = true;
            // 任一顏色欄位變動時重算全部（欄位數不多，成本可忽略），
            // 也涵蓋顏色選擇器寫回值後觸發的 input/change 事件。
            var timer = null;
            var schedule = function () {
                clearTimeout(timer);
                timer = setTimeout(updateAllContrastRatios, 60);
            };
            document.addEventListener('input', function (e) {
                if (e.target && e.target.classList && e.target.classList.contains('color-picker')) {
                    schedule();
                }
            });
            document.addEventListener('change', function (e) {
                if (e.target && e.target.classList && e.target.classList.contains('color-picker')) {
                    schedule();
                }
            });
        }
        updateAllContrastRatios();
    }

    window.ContrastRatio = ContrastRatio;
    window.setupContrastRatioPairs = setupContrastRatioPairs;
    window.updateAllContrastRatios = updateAllContrastRatios;
    window.TadThemesContrastRatioOf = ratioOf;
})();
