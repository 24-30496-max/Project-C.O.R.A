<div class="table-wrap">
    <table class="data">
        <tbody>
            @foreach (config('greenhouse.farm_profile') as $label => $value)
                <tr><th scope="row">{{ $label }}</th><td>{{ $value }}</td></tr>
            @endforeach
        </tbody>
    </table>
</div>
