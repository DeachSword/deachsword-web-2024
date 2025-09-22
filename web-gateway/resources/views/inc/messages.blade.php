@if (View::hasSection('WARNING_MSG'))
    <div class="alert alert-warning">
        @yield('WARNING_MSG')
    </div>
@endif

@hasSection('EXT_MESSAGE')
    @yield('EXT_MESSAGE')
@else
@endif
@if (isset($errors))
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger container mx-auto">
                {!! $error !!}
            </div>
        @endforeach
    @elseif ($errors->has('error'))
        @foreach ($errors->get('error') as $error)
            <div class="alert alert-danger container mx-auto">
                {!! $error !!}
            </div>
        @endforeach
    @endif
    @if ($errors->has('success'))
        @foreach ($errors->get('success') as $error)
            <div class="alert alert-success container mx-auto">
                {{ $error }}
            </div>
        @endforeach
    @endif
@endif
@if (session('success'))
    <div class="alert alert-success container mx-auto">
        {{ session('success') }}
    </div>
@endif
<div class="accordion" id="accordion-alert">
    <div class="accordion-item">
        <h2 class="accordion-header">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                data-bs-target="#eos-pre-alert" aria-expanded="true">
                【Important Notice】Update on the Future of DeachSword (結束營運通知)
            </button>
        </h2>
        <div id="eos-pre-alert" class="accordion-collapse collapse" data-bs-parent="#accordion-alert">
            <div class="accordion-body alert-danger container mx-auto">
                致各位使用者：<br><br>
                感謝大家一直以來對本服務 （下稱 DeachSword）的熱情支持與關注。<br>
                目前，本網站均由我（Emiya / YinMo0913）進行維護並持續開發帶給大家最新內容。<br>
                但由於近期的心境變化，我正在審慎評估 DeachSword 的存留與否。<br><br>

                現階段，已經決定正式結束 DeachSword 服務（EOS）。<br>
                所有服務將在 2025/09/28 正式結束。<br>
                且所有服務的原始代碼均會上傳至 <a href="https://github.com/DeachSword/deachsword-web-2024" target="_blank">GitHub</a>。<br><br>

                很感謝長期以來的支持，我一直以為憑藉著興趣可以支撐下去。<br>
                而事實上，興趣是會隨著時間消逝的。<br>
                提供源碼的部分原因是，也許可以讓某個人因而喜歡上寫程式，就像當初的我一樣。<br><br>

                無論如何，再次感謝大家的陪伴與支持！
                <p class="text-end">2025/09/18 21:24</p>
            </div>
        </div>
    </div>
</div>
