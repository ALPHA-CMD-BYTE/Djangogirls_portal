<?php
// includes/data.php - static marketing content for the Home page (events, resources and members come from MySQL)

const TRACK_INFO = [
    'Web Development' => ['icon' => '🌐', 'text' => 'HTML, CSS, PHP and MySQL: build websites and web apps from scratch.'],
    'Mobile Development' => ['icon' => '📱', 'text' => 'Design and build apps that work well on phones and slow networks.'],
    'Data and AI' => ['icon' => '📊', 'text' => 'Python, charts and simple machine learning for local problems.'],
    'UI/UX Design' => ['icon' => '🎨', 'text' => 'Research users, sketch ideas and test designs in Figma.'],
];

const STEPS = [
    ['Create your account', 'Sign up, choose your track and add your interests.'],
    ['Join workshops and learn', 'Register for events and work through tutorials at your own pace.'],
    ['Connect and grow', 'Ask questions in the forum and get a mentor to guide you.'],
];

// SAMPLE quotes - replace with real member feedback
const TESTIMONIALS = [
    ['I had never written code before. After one workshop I built my first web page.', 'Workshop participant'],
    ['My mentor helped me finish my first project and believe I could do it.', 'Member, Freetown'],
    ['Learning with other women made it much easier to keep going.', 'Community member'],
];

const FAQS = [
    ['Do I need any coding experience?', 'No. Every track starts from the basics and workshops are beginner friendly.'],
    ['Is it free?', 'Yes. Creating an account and joining community events is free.'],
    ['How do I get a mentor?', 'Open the Mentors page, choose a mentor in your track and send a short request.'],
    ['Can I follow more than one track?', 'Yes. Pick extra interests in your profile and your dashboard will recommend content for all of them.'],
];
