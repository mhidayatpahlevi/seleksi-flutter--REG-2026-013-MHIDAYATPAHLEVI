<div class="d-flex flex-wrap my-1">
    @foreach(['pdf'=>['PDF','danger','file-pdf'],'xlsx'=>['Excel','success','file-excel']] as $format=>[$label,$color,$icon])
        <a class="btn btn-outline-{{ $color }} mr-2 my-1" href="{{ route(request()->route()->getName(), ['bulan'=>$bulan,'export'=>$format] + request()->only('unit_id','q')) }}">
            <i class="fas fa-{{ $icon }} mr-1"></i> Ekspor {{ $label }}
        </a>
    @endforeach
</div>
