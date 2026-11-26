{{-- 4-Subject Collaboration matrix. --}}
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Course</th><th>Subject</th><th>Instructor</th><th>Project deliverable and focus</th></tr></thead>
        <tbody>
            @foreach (config('greenhouse.courses') as $course)
                <tr>
                    <td class="nowrap"><strong>{{ $course['code'] }}</strong></td>
                    <td>{{ $course['title'] }}</td>
                    <td>{{ $course['instructor'] }}</td>
                    <td>{{ $course['focus'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
