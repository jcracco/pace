<?php
// Copy this file to words.php in the same folder.
// Edit the lists freely — add, remove, or swap words to your preference.
// Avoid words that are offensive, ambiguous, or hard to spell/pronounce out loud.
// Current pool size: count(adjectives) × count(nouns) × (NUM_MAX - NUM_MIN + 1)
// Default: 50 × 50 × 900 = 2,250,000 combinations
 
define('PACE_PASSWORD_ADJECTIVES', [
    'amber','azure','bold','bright','calm','clear','cool','crisp','deep','fair',
    'firm','fresh','grand','green','grey','keen','kind','lean','light','lively',
    'long','loud','mild','neat','noble','open','plain','prime','pure','quick',
    'quiet','rapid','round','safe','sharp','short','silent','silver','slim','slow',
    'smart','soft','solid','still','strong','swift','tall','warm','wide','wise',
]);
 
define('PACE_PASSWORD_NOUNS', [
    'arch','bay','bluff','brook','cedar','cliff','cloud','coast','creek','crest',
    'dale','dawn','delta','dune','field','fjord','flint','ford','forest','frost',
    'glade','glen','grove','hill','inlet','island','lake','ledge','marsh','meadow',
    'mesa','mist','moor','oak','pass','peak','pine','plain','pond','range',
    'ridge','river','rock','shore','slope','spring','stone','trail','vale','wind',
]);
 
// Number range (inclusive). 3-digit default = 100–999.
define('PACE_PASSWORD_NUM_MIN', 100);
define('PACE_PASSWORD_NUM_MAX', 999);