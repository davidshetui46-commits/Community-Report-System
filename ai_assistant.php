<?php

require_once "security.php";

start_session();

$ai_page = isset($ai_page) ? (string) $ai_page : basename((string) ($_SERVER["PHP_SELF"] ?? ""));

?>
<style>

    .crs-ai-widget {
        position: fixed;
        right: 20px;
        bottom: 20px;
        z-index: 9999;
        font-family: "Segoe UI", Arial, sans-serif;
    }

    .crs-ai-fab {
        width: 56px;
        height: 56px;
        border: none;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        font-size: 26px;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
        transition: transform 0.2s;
        margin-left: auto;
        display: block;
    }

    .crs-ai-fab:hover {
        transform: translateY(-3px);
    }

    .crs-ai-panel {
        width: 350px;
        max-width: calc(100vw - 40px);
        height: 460px;
        max-height: calc(100vh - 100px);
        background: #fff;
        color: #2d3748;
        border-radius: 16px;
        box-shadow: 0 16px 48px rgba(0, 0, 0, 0.25);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        margin-bottom: 12px;
    }

    .crs-ai-panel[hidden] {
        display: none;
    }

    .crs-ai-head {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: #fff;
        padding: 14px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .crs-ai-head strong {
        display: block;
        font-size: 15px;
    }

    .crs-ai-head small {
        display: block;
        font-size: 11px;
        opacity: 0.85;
        margin-top: 2px;
    }

    .crs-ai-head button {
        background: transparent;
        border: none;
        color: #fff;
        font-size: 24px;
        line-height: 1;
        cursor: pointer;
    }

    .crs-ai-messages {
        flex: 1;
        overflow-y: auto;
        padding: 14px;
        background: #f7f8fc;
    }

    .crs-ai-msg {
        max-width: 88%;
        padding: 10px 12px;
        border-radius: 12px;
        font-size: 13px;
        line-height: 1.5;
        margin-bottom: 10px;
        white-space: pre-wrap;
        word-wrap: break-word;
    }

    .crs-ai-msg.bot {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-bottom-left-radius: 2px;
    }

    .crs-ai-msg.user {
        background: #667eea;
        color: #fff;
        margin-left: auto;
        border-bottom-right-radius: 2px;
    }

    .crs-ai-msg.typing {
        color: #718096;
        font-style: italic;
    }

    .crs-ai-quick {
        display: flex;
        gap: 6px;
        overflow-x: auto;
        padding: 8px 12px;
        border-top: 1px solid #e2e8f0;
    }

    .crs-ai-quick button {
        flex: 0 0 auto;
        background: #eef0ff;
        color: #4c4bb1;
        border: none;
        border-radius: 20px;
        padding: 6px 10px;
        font-size: 11px;
        cursor: pointer;
    }

    .crs-ai-form {
        display: flex;
        gap: 8px;
        padding: 10px 12px;
        border-top: 1px solid #e2e8f0;
    }

    .crs-ai-form input {
        flex: 1;
        min-width: 0;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 9px 12px;
        font-size: 13px;
        font-family: inherit;
        outline: none;
    }

    .crs-ai-form input:focus {
        border-color: #667eea;
    }

    .crs-ai-form button {
        background: #667eea;
        color: #fff;
        border: none;
        border-radius: 20px;
        padding: 9px 14px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }

    .crs-ai-form button:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

</style>

<div class="crs-ai-widget">

    <div class="crs-ai-panel" id="crsAiPanel" hidden role="dialog" aria-label="Msaidizi wa AI">

        <div class="crs-ai-head">
            <div>
                <strong>Msaidizi wa AI</strong>
                <small>Huduma za Kuripoti Jamii</small>
            </div>
            <button type="button" id="crsAiClose" aria-label="Funga">&times;</button>
        </div>

        <div class="crs-ai-messages" id="crsAiMessages" aria-live="polite">
            <div class="crs-ai-msg bot">Habari! Mimi ni msaidizi wa mfumo huu. Ninaweza kukusaidia jinsi ya kuripoti tatizo, kulifuatilia, au kuelewa hali ya ripoti yako.</div>
        </div>

        <div class="crs-ai-quick">
            <button type="button" data-question="Ninawezaje kuripoti tatizo?">Ninaripotije?</button>
            <button type="button" data-question="Ninawezaje kufuatilia ripoti yangu?">Kufuatilia</button>
            <button type="button" data-question="Namba ya kumbukumbu ni ya nini?">Namba ya kumbukumbu</button>
        </div>

        <form class="crs-ai-form" id="crsAiForm">
            <input type="text" id="crsAiInput" maxlength="1000" placeholder="Andika swali lako..." aria-label="Swali lako" required>
            <button type="submit" id="crsAiSend">Tuma</button>
        </form>

    </div>

    <button type="button" class="crs-ai-fab" id="crsAiFab" aria-label="Fungua msaidizi wa AI" title="Msaidizi wa AI">?</button>

</div>

<script>

    (function () {
        var token = <?php echo json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        var page = <?php echo json_encode($ai_page, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        var panel = document.getElementById("crsAiPanel");
        var messages = document.getElementById("crsAiMessages");
        var form = document.getElementById("crsAiForm");
        var input = document.getElementById("crsAiInput");
        var fab = document.getElementById("crsAiFab");
        var close = document.getElementById("crsAiClose");
        var send = document.getElementById("crsAiSend");

        function addMessage(text, who) {
            var div = document.createElement("div");
            div.className = "crs-ai-msg " + who;
            div.textContent = text;
            messages.appendChild(div);
            messages.scrollTop = messages.scrollHeight;
            return div;
        }

        function toggle(open) {
            panel.hidden = !open;
            if (open) {
                input.focus();
            }
        }

        fab.addEventListener("click", function () {
            toggle(panel.hidden);
        });

        close.addEventListener("click", function () {
            toggle(false);
        });

        function ask(question) {
            question = (question || "").trim();
            if (question === "" || send.disabled) {
                return;
            }

            addMessage(question, "user");
            input.value = "";
            send.disabled = true;

            var typing = addMessage("Anafikiri...", "bot typing");

            fetch("ai_api.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    action: "chat",
                    message: question,
                    page: page,
                    csrf_token: token
                })
            })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error("http");
                }
                return response.json();
            })
            .then(function (data) {
                typing.remove();
                addMessage(data.reply || "Samahani, jaribu tena.", "bot");
            })
            .catch(function () {
                typing.remove();
                addMessage("Samahani, msaidizi wa AI hawezi kufikika kwa sasa.", "bot");
            })
            .finally(function () {
                send.disabled = false;
                input.focus();
            });
        }

        form.addEventListener("submit", function (event) {
            event.preventDefault();
            ask(input.value);
        });

        var quickButtons = document.querySelectorAll(".crs-ai-quick button");
        for (var i = 0; i < quickButtons.length; i++) {
            quickButtons[i].addEventListener("click", function () {
                ask(this.getAttribute("data-question"));
            });
        }
    })();

</script>
