<x-layout title="파일이 너무 큽니다">
    <section class="not-found">
        <div class="prompt mono">$ echo $?</div>
        <p class="not-found__msg">413</p>
        <h1 class="page-title">파일이 너무 큽니다</h1>
        <p class="lead">보낸 내용이 서버가 받을 수 있는 크기를 넘었습니다. 이미지는 한 장에 5MB까지 올릴 수 있습니다.
            5MB보다 작은데도 이 화면이 나오면 php.ini의 post_max_size 값을 올려 주세요. (README 참고)</p>
        <div class="actions">
            <a class="btn btn--primary" href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}">돌아가기</a>
        </div>
    </section>
</x-layout>
