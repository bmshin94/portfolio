{{-- 이미지 목록의 한 줄. 화면에서 바로 그리는 줄과, 끌어다 놓은 뒤 자바스크립트가 복사해 채우는 <template> 이 같이 쓴다. --}}
<li class="image-item">
    <img src="{{ $url }}" alt="" loading="lazy" width="96" height="72" data-image-thumb>
    <div class="image-item__main">
        <label class="visually-hidden" for="{{ $codeId }}" data-image-code-label>본문에 붙여 넣을 코드</label>
        <input type="text" id="{{ $codeId }}" class="mono" readonly value="{{ $url === '' ? '' : "![설명]({$url})" }}" data-image-code>
    </div>
    <form method="POST" action="{{ $deleteUrl }}" class="inline-form" data-image-delete>
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn--small">삭제</button>
    </form>
</li>
