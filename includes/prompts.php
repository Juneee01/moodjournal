<?php
function get_random_prompt(): string {
    $prompts = [
        "What's one thing that went okay today?",
        "What's taking up the most space in your head right now?",
        "Did anything make you pause or smile today?",
        "What do you need more of tomorrow?",
        "If today had a title, what would it be?",
        "What's one small thing you're grateful for?",
        "Is there something you want to let go of?",
    ];
    return $prompts[array_rand($prompts)];
}