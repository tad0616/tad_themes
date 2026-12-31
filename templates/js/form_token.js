/**
 * 送出表單前先換發新的 XOOPS 權杖，避免頁面開太久、重複點按或回上一頁時出現「表單已逾時」。
 * 伺服器端仍會逐次驗證權杖；換發失敗（例如已登出）時不送出，填寫內容留在頁面上。
 */
(function () {
    'use strict';

    var RENEW_URL = 'main.php?op=renew_token';
    var FIELD = 'input[name="XOOPS_TOKEN_REQUEST"]';
    var KEEP_ALIVE_MS = 5 * 60 * 1000;
    var RESUBMIT_LOCK_MS = 5000;
    var DOWNLOAD_LOCK_MS = 1000;
    var TIMEOUT_MS = 20000;

    var busy = false;      // 換發中或剛送出，忽略重複送出
    var passing = false;   // 已換好權杖，讓這次送出直接通過
    var active = false;    // 上次換發後使用者是否有填寫動作
    var queue = Promise.resolve();

    function requestToken() {
        var controller = new AbortController();
        var timer = setTimeout(function () { controller.abort(); }, TIMEOUT_MS);

        return fetch(RENEW_URL, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json' },
            signal: controller.signal
        }).then(function (response) {
            // 登入失效時會拿到 HTML 頁面，json() 會失敗而進入錯誤處理
            return response.json();
        }).then(function (data) {
            if (!data || !data.token) {
                throw new Error('no token');
            }
            document.querySelectorAll(FIELD).forEach(function (input) {
                input.value = data.token;
            });
        }).finally(function () {
            clearTimeout(timer);
        });
    }

    // 依序換發，避免同時進行的請求互相覆寫 session 內的權杖
    function renew() {
        var result = queue.then(requestToken);
        queue = result.catch(function () {});
        return result;
    }

    function showError() {
        var text = window.TadThemesTokenText || {};
        if (window.Swal) {
            window.Swal.fire({ icon: 'error', text: text.fail, confirmButtonText: text.ok, confirmButtonColor: '#1e40af' });
        } else {
            window.alert(text.fail);
        }
    }

    // 冒泡階段才處理，讓表單驗證先執行；驗證未過（已取消送出）就不換發
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (passing || event.defaultPrevented || !form.querySelector(FIELD)) {
            return;
        }

        event.preventDefault();
        if (busy) {
            return;
        }
        busy = true;
        // 按鈕的 name、value、formaction 決定要執行的動作，重送時必須保留
        var submitter = event.submitter;

        renew().then(function () {
            passing = true;
            try {
                form.requestSubmit(submitter || undefined);
            } finally {
                passing = false;
            }
            // 下載風格檔不會離開頁面，只短暫鎖定，避免接著按儲存沒有反應
            var isDownload = !!form.querySelector('input[name="op"][value="download_zip"]');
            setTimeout(function () { busy = false; }, isDownload ? DOWNLOAD_LOCK_MS : RESUBMIT_LOCK_MS);
        }).catch(function () {
            busy = false;
            showError();
        });
    });

    window.addEventListener('pageshow', function () { busy = false; });

    // 持續填寫時定期連線，避免編輯途中被登出；閒置時不延長登入時間
    ['input', 'change', 'click'].forEach(function (type) {
        document.addEventListener(type, function () { active = true; }, true);
    });
    setInterval(function () {
        if (active && !busy) {
            active = false;
            renew().catch(function () {});
        }
    }, KEEP_ALIVE_MS);
})();
