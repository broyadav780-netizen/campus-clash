<?php
$name ="shivank";
echo "hello $name";
echo 'hello $name';
echo"hello , $name";
const PASS_MARKS = 40;
$marks = 94;
if($marks >= PASS_MARKS){
    echo "Congratulations $name, you have passed the exam.";
} else {
    echo "Sorry $name, you have failed the exam.";
}

$i = 1;
while($i <= 5){
    echo  "$i";
    $i++;
}
$i = 1;
do{
    echo  "$i";
    $i++;
}while($i <= 5);

$members = array("shivank", "john", "alice", "bob");
foreach($members as $member){
    echo "Hello $member, welcome to the team!";
}

function greet($name){
    echo "Hello $name, welcome!";
}
greet("shivank");

function greetFamilyName($name, $familyname, $year){
    echo "Hello $name $familyname, you were born in $year!";
}   
greetFamilyName("shivank", "mishtra","2007");

function add($a, $b){
    $sum = $a + $b;
    return $sum;
}
echo add(5, 10);

function add_five($value){
    $value += 5;
    return $value;
}
echo add_five(13);

function sumNumbers(...$numbers){
    $sum = 0;
    foreach($numbers as $number){
        $sum += $number;
    }
    return $sum;
}
echo sumNumbers(1, 2, 3, 4, 5);
function addNumbers(float $a, float $b): float {
    return $a + $b;
}
echo addNumbers(5.5, 10.5);
?>