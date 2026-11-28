<nav class="cx-subnav" aria-label="Quick jump" data-subnav>
    <div class="container">
        <ul>
            @foreach ([
                'overview' => 'Overview',
                'client-profile' => 'Client Profile',
                'problem-solution' => 'Problem & Solution',
                'objectives' => 'Objectives',
                'integration' => 'Web-to-IoT Integration',
                'hardware' => 'Hardware',
                'researchers' => 'Researchers',
                'faqs' => 'FAQs',
            ] as $id => $label)
                <li><a href="#{{ $id }}" data-subnav-link>{{ $label }}</a></li>
            @endforeach
        </ul>
    </div>
</nav>
