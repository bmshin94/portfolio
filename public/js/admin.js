/*
 * 관리 화면: 본문 칸에 이미지를 끌어다 놓거나 붙여 넣으면 바로 올리고,
 * 커서 자리에 ![설명](주소) 코드를 넣는다. 빌드 도구 없이 이 파일 하나로 동작한다.
 * 자바스크립트가 꺼져 있어도 수정 화면 아래의 올리기 폼으로 이미지를 올릴 수 있다.
 */
(function () {
    'use strict';

    var area = document.querySelector('textarea[data-upload-url]');
    if (!area || !window.fetch || !window.FormData) {
        return;
    }

    var uploadUrl = area.getAttribute('data-upload-url');
    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    var token = tokenMeta ? tokenMeta.getAttribute('content') : '';
    var keyInput = area.form ? area.form.querySelector('input[name="upload_key"]') : null;
    var status = document.getElementById('body-upload-status');
    var allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    var maxBytes = 5 * 1024 * 1024;
    var pending = 0;
    var counter = 0;

    function say(message, isError) {
        if (!status) {
            return;
        }
        status.textContent = message;
        status.classList.toggle('is-error', !!isError);
    }

    // 커서 자리에 글을 넣는다. 앞뒤를 줄바꿈으로 띄워 이미지 코드가 한 줄을 차지하게 한다.
    function insertAtCursor(text) {
        var start = area.selectionStart;
        var end = area.selectionEnd;
        var before = area.value.slice(0, start);
        var after = area.value.slice(end);
        var lead = before === '' || /\n$/.test(before) ? '' : '\n';
        var trail = /^\n/.test(after) ? '' : '\n';
        area.value = before + lead + text + trail + after;
        var caret = (before + lead + text + trail).length;
        area.setSelectionRange(caret, caret);
    }

    function replaceText(from, to) {
        var at = area.value.indexOf(from);
        if (at === -1) {
            if (to) {
                insertAtCursor(to);
            }
            return;
        }
        var removeNewline = to === '' && area.value.charAt(at + from.length) === '\n';
        area.value = area.value.slice(0, at) + to + area.value.slice(at + from.length + (removeNewline ? 1 : 0));
    }

    // 수정 화면의 이미지 목록에 방금 올린 이미지를 한 줄 더한다. (새 프로젝트 화면에는 목록이 없다)
    function addToImageList(data) {
        var list = document.querySelector('[data-image-list]');
        var template = document.getElementById('image-item-template');
        if (!list || !template || !data.delete_url || !template.content) {
            return;
        }
        var row = template.content.firstElementChild.cloneNode(true);
        var codeId = 'code-new-' + counter;
        row.querySelector('[data-image-thumb]').setAttribute('src', data.url);
        row.querySelector('[data-image-code]').value = data.markdown;
        row.querySelector('[data-image-code]').id = codeId;
        row.querySelector('[data-image-code-label]').setAttribute('for', codeId);
        row.querySelector('[data-image-delete]').setAttribute('action', data.delete_url);
        list.appendChild(row);

        var empty = document.querySelector('[data-image-empty]');
        var guide = document.querySelector('[data-image-guide]');
        if (empty) {
            empty.hidden = true;
        }
        if (guide) {
            guide.hidden = false;
        }
    }

    function errorMessage(response, data) {
        if (data && data.errors) {
            var first = data.errors.image || data.errors.upload_key;
            if (first && first[0]) {
                return first[0];
            }
        }
        if (response.status === 413) {
            return '파일이 너무 큽니다. 이미지는 5MB까지 올릴 수 있습니다.';
        }
        if (response.status === 401 || response.status === 419) {
            return '로그인이 끝났습니다. 쓴 내용을 따로 복사해 둔 뒤 화면을 새로 고쳐 주세요.';
        }
        return '이미지를 올리지 못했습니다. 잠시 후 다시 시도해 주세요.';
    }

    function upload(file) {
        var label = file.name || '이미지';

        if (allowed.indexOf(file.type) === -1) {
            say(label + ': jpg, png, webp, gif 이미지만 올릴 수 있습니다.', true);
            return;
        }
        if (file.size > maxBytes) {
            say(label + ': 이미지는 5MB까지 올릴 수 있습니다.', true);
            return;
        }

        counter += 1;
        var marker = '![올리는 중… ' + label + ' #' + counter + ']()';
        insertAtCursor(marker);
        pending += 1;
        say('이미지를 올리는 중입니다…', false);

        var body = new FormData();
        body.append('image', file, file.name || 'image.png');
        if (keyInput) {
            body.append('upload_key', keyInput.value);
        }

        fetch(uploadUrl, {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            return response.json().catch(function () { return null; }).then(function (data) {
                if (!response.ok || !data || !data.markdown) {
                    throw new Error(errorMessage(response, data));
                }
                return data;
            });
        }).then(function (data) {
            replaceText(marker, data.markdown);
            addToImageList(data);
            say('이미지를 올렸습니다. 본문의 "설명"을 그림 설명으로 바꿔 주세요.', false);
        }).catch(function (error) {
            replaceText(marker, '');
            say(label + ': ' + (error && error.message ? error.message : '이미지를 올리지 못했습니다.'), true);
        }).then(function () {
            pending -= 1;
        });
    }

    function imageFiles(list) {
        var files = [];
        for (var i = 0; list && i < list.length; i += 1) {
            files.push(list[i]);
        }
        return files;
    }

    function hasFiles(event) {
        var types = event.dataTransfer ? event.dataTransfer.types : null;
        return !!types && Array.prototype.indexOf.call(types, 'Files') !== -1;
    }

    area.addEventListener('dragover', function (event) {
        if (hasFiles(event)) {
            event.preventDefault();
            event.dataTransfer.dropEffect = 'copy';
            area.classList.add('is-dragover');
        }
    });

    area.addEventListener('dragleave', function () {
        area.classList.remove('is-dragover');
    });

    area.addEventListener('drop', function (event) {
        area.classList.remove('is-dragover');
        var files = imageFiles(event.dataTransfer ? event.dataTransfer.files : null);
        if (files.length === 0) {
            return;
        }
        event.preventDefault();
        area.focus();
        files.forEach(upload);
    });

    area.addEventListener('paste', function (event) {
        var files = imageFiles(event.clipboardData ? event.clipboardData.files : null).filter(function (file) {
            return /^image\//.test(file.type);
        });
        if (files.length === 0) {
            return;
        }
        event.preventDefault();
        files.forEach(upload);
    });

    if (area.form) {
        area.form.addEventListener('submit', function (event) {
            if (pending > 0) {
                event.preventDefault();
                say('이미지를 올리는 중입니다. 끝난 뒤 다시 저장해 주세요.', true);
            }
        });
    }
})();
