
"use strict";

// Approximate nutrition values per 100 grams.
// Values vary by brand, cooking method and recipe.

const FOOD_DATA = [
    {
        id: "rice",
        name: "Rice, cooked",
        ar: "أرز مطبوخ",
        aliases: ["rice", "رز", "ارز"],
        kcal: 130,
        protein: 2.7,
        carbs: 28.2,
        fat: 0.3
    },
    {
        id: "chicken",
        name: "Chicken breast, cooked",
        ar: "صدر دجاج مطبوخ",
        aliases: ["chicken", "chicken breast", "دجاج", "صدر دجاج"],
        kcal: 165,
        protein: 31,
        carbs: 0,
        fat: 3.6
    },
    {
        id: "egg",
        name: "Boiled egg",
        ar: "بيض مسلوق",
        aliases: ["egg", "eggs", "بيض", "بيضة"],
        kcal: 155,
        protein: 12.6,
        carbs: 1.1,
        fat: 10.6
    },
    {
        id: "bread",
        name: "Whole wheat bread",
        ar: "خبز قمح كامل",
        aliases: ["bread", "toast", "خبز", "توست"],
        kcal: 247,
        protein: 13,
        carbs: 41,
        fat: 4.2
    },
    {
        id: "milk",
        name: "Milk, whole",
        ar: "حليب كامل الدسم",
        aliases: ["milk", "حليب", "لبن حليب"],
        kcal: 61,
        protein: 3.2,
        carbs: 4.8,
        fat: 3.3
    },
    {
        id: "banana",
        name: "Banana",
        ar: "موز",
        aliases: ["banana", "موز", "موزة"],
        kcal: 89,
        protein: 1.1,
        carbs: 22.8,
        fat: 0.3
    },
    {
        id: "apple",
        name: "Apple",
        ar: "تفاح",
        aliases: ["apple", "تفاح", "تفاحة"],
        kcal: 52,
        protein: 0.3,
        carbs: 13.8,
        fat: 0.2
    },
    {
        id: "oats",
        name: "Oats, dry",
        ar: "شوفان جاف",
        aliases: ["oats", "oatmeal", "شوفان"],
        kcal: 389,
        protein: 16.9,
        carbs: 66.3,
        fat: 6.9
    },
    {
        id: "yogurt",
        name: "Plain yogurt",
        ar: "زبادي سادة",
        aliases: ["yogurt", "yoghurt", "زبادي", "لبن"],
        kcal: 61,
        protein: 3.5,
        carbs: 4.7,
        fat: 3.3
    },
    {
        id: "potato",
        name: "Boiled potato",
        ar: "بطاطا مسلوقة",
        aliases: ["potato", "potatoes", "بطاطا", "بطاطس"],
        kcal: 87,
        protein: 1.9,
        carbs: 20.1,
        fat: 0.1
    },
    {
        id: "salmon",
        name: "Salmon, cooked",
        ar: "سلمون مطبوخ",
        aliases: ["salmon", "سلمون"],
        kcal: 206,
        protein: 22.1,
        carbs: 0,
        fat: 12.4
    },
    {
        id: "tuna",
        name: "Tuna in water, drained",
        ar: "تونة بالماء",
        aliases: ["tuna", "تونة"],
        kcal: 116,
        protein: 25.5,
        carbs: 0,
        fat: 0.8
    },
    {
        id: "cheese",
        name: "Cheddar cheese",
        ar: "جبنة شيدر",
        aliases: ["cheese", "cheddar", "جبنة", "جبن"],
        kcal: 403,
        protein: 24.9,
        carbs: 1.3,
        fat: 33.1
    },
    {
        id: "chickpeas",
        name: "Chickpeas, boiled",
        ar: "حمص حب مسلوق",
        aliases: ["chickpeas", "chickpea", "حمص حب"],
        kcal: 164,
        protein: 8.9,
        carbs: 27.4,
        fat: 2.6
    },
    {
        id: "hummus",
        name: "Hummus dip",
        ar: "حمص بالطحينة",
        aliases: ["hummus", "حمص", "حمص بطحينة"],
        kcal: 166,
        protein: 7.9,
        carbs: 14.3,
        fat: 9.6
    },
    {
        id: "falafel",
        name: "Falafel",
        ar: "فلافل",
        aliases: ["falafel", "فلافل"],
        kcal: 333,
        protein: 13.3,
        carbs: 31.8,
        fat: 17.8
    },
    {
        id: "lentils",
        name: "Lentils, boiled",
        ar: "عدس مسلوق",
        aliases: ["lentils", "lentil", "عدس"],
        kcal: 116,
        protein: 9,
        carbs: 20.1,
        fat: 0.4
    },
    {
        id: "mujaddara",
        name: "Mujaddara",
        ar: "مجدرة",
        aliases: ["mujaddara", "mjaddara", "مجدرة"],
        kcal: 160,
        protein: 5.5,
        carbs: 25,
        fat: 4.5
    },
    {
        id: "oliveoil",
        name: "Olive oil",
        ar: "زيت زيتون",
        aliases: ["olive oil", "زيت زيتون"],
        kcal: 884,
        protein: 0,
        carbs: 0,
        fat: 100
    },
    {
        id: "cucumber",
        name: "Cucumber",
        ar: "خيار",
        aliases: ["cucumber", "خيار"],
        kcal: 15,
        protein: 0.7,
        carbs: 3.6,
        fat: 0.1
    },
    {
        id: "tomato",
        name: "Tomato",
        ar: "بندورة",
        aliases: ["tomato", "tomatoes", "بندورة", "طماطم"],
        kcal: 18,
        protein: 0.9,
        carbs: 3.9,
        fat: 0.2
    },
    {
        id: "avocado",
        name: "Avocado",
        ar: "أفوكادو",
        aliases: ["avocado", "افوكادو", "أفوكادو"],
        kcal: 160,
        protein: 2,
        carbs: 8.5,
        fat: 14.7
    },
    {
        id: "almonds",
        name: "Almonds",
        ar: "لوز",
        aliases: ["almonds", "almond", "لوز"],
        kcal: 579,
        protein: 21.2,
        carbs: 21.6,
        fat: 49.9
    },
    {
        id: "dates",
        name: "Dates",
        ar: "تمر",
        aliases: ["dates", "date fruit", "تمر", "تمور"],
        kcal: 282,
        protein: 2.5,
        carbs: 75,
        fat: 0.4
    },
    {
        id: "pasta",
        name: "Pasta, cooked",
        ar: "معكرونة مطبوخة",
        aliases: ["pasta", "macaroni", "معكرونة", "مكرونة"],
        kcal: 158,
        protein: 5.8,
        carbs: 30.9,
        fat: 0.9
    },
    {
        id: "beans",
        name: "Kidney beans, cooked",
        ar: "فاصولياء حمراء مطبوخة",
        aliases: ["beans", "kidney beans", "فاصولياء"],
        kcal: 127,
        protein: 8.7,
        carbs: 22.8,
        fat: 0.5
    }
];
