<?php
function seed_base(): void {
    foreach ([
        'institute' => 'কক্সবাজার সরকারি পলিটেকনিক ইনস্টিটিউট', 'library_name' => 'কেন্দ্রীয় গ্রন্থাগার',
        'address' => 'লিংক রোড, ঝিলংজা, কক্সবাজার', 'phone' => '', 'email' => '',
        'hours' => "রবি থেকে বৃহস্পতিবার\nসকাল ৯টা থেকে বিকাল ৪টা",
        'days_student' => '14', 'days_teacher' => '30', 'limit_student' => '3', 'limit_teacher' => '6',
        'fine_per_day' => '2', 'max_renewals' => '1', 'weekly_off' => '5,6', 'logo' => 'logo.png', 'demo' => '0',
    ] as $k => $v) q('INSERT INTO settings VALUES(?,?)', [$k, $v]);
    foreach ([
        ['কম্পিউটার টেকনোলজি', 'কম্পিউটার', '#1f5f8b'], ['সিভিল টেকনোলজি', 'সিভিল', '#8a4b2a'],
        ['ইলেকট্রিক্যাল টেকনোলজি', 'ইলেকট্রিক্যাল', '#9a6b00'], ['রেফ্রিজারেশন অ্যান্ড এয়ারকন্ডিশনিং', 'আরএসি', '#176b6b'],
        ['ফুড টেকনোলজি', 'ফুড', '#4d6b1f'], ['ট্যুরিজম অ্যান্ড হসপিটালিটি', 'ট্যুরিজম', '#7a3560'],
        ['সাধারণ ও সম্পর্কিত বিষয়', 'সাধারণ', '#43437a'],
    ] as $d) q('INSERT INTO departments(name,short,color) VALUES(?,?,?)', $d);
}

/* নিচের সবকিছু শুধু দেখানোর জন্য। সেটিংস থেকে এক ক্লিকে মুছে ফেলা যায়। */
function seed_demo(): void {
    $books = [
        ['Programming in ANSI C','E. Balagurusamy',1,3,'ক-১',4], ['Let Us C','Yashavant Kanetkar',1,3,'ক-১',3],
        ['Data Communications and Networking','Behrouz A. Forouzan',1,5,'ক-২',2], ['Database System Concepts','Silberschatz, Korth, Sudarshan',1,5,'ক-২',3],
        ['Operating System Concepts','Silberschatz, Galvin, Gagne',1,6,'ক-৩',2], ['Digital Design','M. Morris Mano',1,4,'ক-৩',3],
        ['Surveying, Volume 1','B. C. Punmia',2,3,'খ-১',4], ['Building Construction','S. C. Rangwala',2,4,'খ-১',3],
        ['Engineering Materials','S. C. Rangwala',2,3,'খ-২',2], ['Estimating and Costing in Civil Engineering','B. N. Dutta',2,6,'খ-২',2],
        ['A Textbook of Electrical Technology','B. L. Theraja, A. K. Theraja',3,3,'গ-১',5], ['Principles of Electronics','V. K. Mehta, Rohit Mehta',3,3,'গ-১',3],
        ['Electrical Machinery','P. S. Bimbhra',3,5,'গ-২',2], ['Refrigeration and Air Conditioning','C. P. Arora',4,5,'ঘ-১',3],
        ['A Textbook of Refrigeration and Air Conditioning','R. S. Khurmi, J. K. Gupta',4,4,'ঘ-১',2], ['Food Science','Norman N. Potter, Joseph H. Hotchkiss',5,3,'ঙ-১',3],
        ['Food Microbiology','William C. Frazier, Dennis C. Westhoff',5,5,'ঙ-১',2], ['Tourism: Principles and Practice','Chris Cooper et al.',6,3,'চ-১',3],
        ['Food and Beverage Service','Dennis Lillicrap, John Cousins',6,4,'চ-১',2], ['Higher Engineering Mathematics','B. S. Grewal',7,1,'ছ-১',5],
        ['সঞ্চয়িতা','রবীন্দ্রনাথ ঠাকুর',7,null,'ছ-৩',2], ['সঞ্চিতা','কাজী নজরুল ইসলাম',7,null,'ছ-৩',2], ['পথের পাঁচালী','বিভূতিভূষণ বন্দ্যোপাধ্যায়',7,null,'ছ-৩',1],
    ];
    foreach ($books as [$t, $a, $d, $s, $shelf, $n]) {
        q('INSERT INTO books(title,author,department_id,semester,shelf) VALUES(?,?,?,?,?)', [$t, $a, $d, $s, $shelf]);
        add_copies((int) db()->lastInsertId(), $n);
    }
    $pin = password_hash('1234', PASSWORD_DEFAULT);
    $members = [
        ['600101','নমুনা: সাদিয়া আক্তার','student',1,'২০২৩-২৪',5], ['600102','নমুনা: তানভীর হাসান','student',1,'২০২৩-২৪',5],
        ['600201','নমুনা: রাকিবুল ইসলাম','student',2,'২০২৪-২৫',3], ['600301','নমুনা: নুসরাত জাহান','student',3,'২০২৪-২৫',3],
        ['600401','নমুনা: মেহেদী করিম','student',4,'২০২৩-২৪',5], ['600501','নমুনা: ফারজানা ইয়াসমিন','student',5,'২০২৫-২৬',1],
        ['T-01','নমুনা: শিক্ষক','teacher',1,'',null],
    ];
    foreach ($members as $m) q('INSERT INTO members(code,name,type,department_id,session,semester,pin) VALUES(?,?,?,?,?,?,?)', [...$m, $pin]);
    // [কপি, সদস্য, কতদিন আগে ইস্যু, কতদিন আগে ফেরত]
    foreach ([[1,1,5,null],[20,1,22,null],[8,2,12,null],[24,3,25,null],[34,4,14,null],[44,5,3,null],[2,6,40,28],[12,3,35,20],[60,7,10,null]] as [$c,$m,$ago,$ret]) {
        $on = date('Y-m-d', strtotime("-$ago days"));
        q('INSERT INTO loans(copy_id,member_id,issued_on,due_on,returned_on) VALUES(?,?,?,?,?)',
            [$c, $m, $on, date('Y-m-d', strtotime("$on +14 days")), $ret === null ? null : date('Y-m-d', strtotime("-$ret days"))]);
    }
    q('INSERT INTO requests(book_id,member_id,made_on) VALUES(?,?,?)', [3, 2, today()]);
    q("UPDATE settings SET v='1' WHERE k='demo'");
}
