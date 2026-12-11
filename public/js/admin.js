/*
 * 관리 화면: 첨부 이미지 칸에서 고른 사진을 저장 전에 미리 보여 준다.
 * 빌드 도구 없이 이 파일 하나로 동작한다. 자바스크립트가 꺼져 있어도 사진은 저장할 때 함께 올라간다.
 */
(function () {
    'use strict';

    var input = document.getElementById('images');
    var list = document.querySelector('[data-attach-preview]');
    if (!input || !list || !window.URL || !URL.createObjectURL) {
        return;
    }

    var urls = [];

    input.addEventListener('change', function () {
        urls.forEach(function (url) { URL.revokeObjectURL(url); });
        urls = [];
        list.textContent = '';

        var files = Array.prototype.slice.call(input.files || []);
        files.forEach(function (file) {
            var item = document.createElement('li');
            var name = document.createElement('span');
            name.textContent = file.name;

            if (/^image\//.test(file.type)) {
                var img = document.createElement('img');
                var url = URL.createObjectURL(file);
                urls.push(url);
                img.src = url;
                img.alt = '';
                item.appendChild(img);
            }

            item.appendChild(name);
            list.appendChild(item);
        });

        list.hidden = files.length === 0;
    });
})();
