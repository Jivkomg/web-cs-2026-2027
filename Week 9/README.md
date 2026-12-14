# Лекция 9: JavaScript 2

Тази лекция е в два дяла:
- **Част 1: Въведение.** Този път не учим нови „команди", а как работи езикът отвътре (scope, `this`, прототипи), как се подрежда по-голям код (модули, класове) и какви инструменти има около него (Node, Babel, библиотеки).
- **Част 2: Задача.** Приложение за следене на личните разходи на 5 итерации. То събира почти всичко от въведението.

**Какво се предполага, че знаете:** `let` / `const`, функции и стрелкови функции, масиви и обекти, DOM и събития, JSON и `fetch` с `async` / `await`.

---

# Част 1: Въведение

## 1. Scope: къде живее една променлива

**Scope** (област на видимост) е мястото в кода, където една променлива съществува и може да се ползва.

| Ключова дума | Scope | Може ли отново да се декларира? |
|---|---|---|
| `var` | **Функцията**, в която е декларирана (блоковете `if`, `for`, `while` **не** са граница) | Да |
| `let` | **Блокът** `{ … }`, в който е декларирана | Не |
| `const` | **Блокът** `{ … }`, в който е декларирана | Не |

```js
function test() {
    if (true) {
        var a = 1;         // var: живее в цялата функция
        let b = 2;         // let: живее само в този блок
        const c = 3;       // const: също само в този блок
    }

    console.log(a);        // 1
    // console.log(b);     // ❌ ReferenceError: b is not defined
    // console.log(c);     // ❌ ReferenceError: c is not defined
}

test();
```

> ✅ **Ползвайте `const` и `let`, не `var`.** Блоковият scope е по-предвидим: променливата живее точно там, където я виждате написана.

### Какво ще изведе?

Помислете, преди да отворите отговора:

```js
var x = 3;

function test() {
    if (true) {
        var y = 6;                 // декларация вътре в if
    }
    console.log(y);                // 1) ?

    z = 8;                         // декларация няма!

    for (var i = 0; i < 10; i++) {
        // нещо се прави
    }
    console.log(i);                // 2) ?
}

test();
console.log(typeof i);             // 3) ?
console.log(x, z);                 // 4) ?
```

<details>
<summary>Отговор</summary>

1. `6`: `var y` е на ниво функция, а не на ниво `if`.
2. `10`: след цикъла `i` продължава да живее, защото `var` не се ограничава от `for`.
3. `'undefined'`: `i` съществува само в `test`, а тук сме извън нея. (`typeof` на несъществуваща променлива не дава грешка.)
4. `3 8`: на `z` никога не е казано `var`, `let` или `const`, затова JavaScript го създава като **глобална** променлива (в браузъра: `window.z`).

С `let` вместо `var` редове 1) и 2) дават `ReferenceError`.

</details>

### Как JavaScript търси променлива

Когато видите име, JavaScript го търси първо в текущия scope, после в обграждащия, и така нагоре до глобалния. Спира на първото намерено.

```js
const city = 'София';              // глобален scope

function outer() {
    const country = 'България';     // scope на outer

    function inner() {
        const street = 'Витоша';    // scope на inner
        console.log(street, country, city);   // 'Витоша' 'България' 'София'
    }

    inner();
    // console.log(street);         // ❌ отвън вътрешното не се вижда
}

outer();
```

Вътрешната функция вижда външните променливи, но не обратното.

### Strict mode и случайните глобални променливи

В примера по-горе `z = 8` без декларация мълчаливо създаде глобална променлива. Това е честа причина за грешки: една буква сгрешено и вече имате нова променлива.

```js
'use strict';                       // първият ред на файла включва строгия режим

function oops() {
    total = 5;                      // ❌ ReferenceError: total is not defined
}
```

- Строгият режим превръща тези мълчаливи грешки в видими.
- **ES модулите** (раздел 4) са винаги в строг режим.
- `var` в основата на **обикновен** скрипт създава свойство на `window`, а `let` и `const` не:

```js
var a = 1;
let b = 2;

console.log(window.a);   // 1
console.log(window.b);   // undefined
```

### Closure: функцията помни

**Closure** (затваряне) значи, че една функция запазва достъп до променливите на мястото, където е **създадена**, дори след като външната функция е приключила.

```js
function createCounter() {
    let count = 0;              // тази променлива е "затворена" във функцията по-долу

    return () => {
        count++;                // вътрешната функция още вижда count
        return count;
    };
}

const counterA = createCounter();
const counterB = createCounter();

counterA();   // 1
counterA();   // 2
counterB();   // 1: всеки брояч има СВОЯ променлива count
```

Никой отвън не може да пипне `count`. Може само да извика функцията. Това е най-простият начин в JavaScript да има „скрита" променлива (виж раздел 4).

#### Най-известната клопка: `var` в цикъл

```js
for (var i = 0; i < 3; i++) {
    setTimeout(() => console.log(i), 0);   // след края на цикъла: 3, 3, 3
}

for (let j = 0; j < 3; j++) {
    setTimeout(() => console.log(j), 0);   // 0, 1, 2
}
```

- С `var` има **една** променлива `i` за целия цикъл. Когато функциите най-после се изпълнят, цикълът е свършил и `i` е `3`.
- С `let` **всяка обиколка** получава **своя** `j`, и всяка функция помни своята.

> 💡 Същото се случва, когато закачате `addEventListener` в цикъл върху няколко бутона: с `let i` всеки бутон знае своя номер.

---

## 2. `this`: кой ме извика?

`this` е специална променлива вътре във функция. Тя **не** зависи от това къде функцията е написана, а от това **как е извикана**.

> **Простото правило:** при `обект.метод()` `this` е това, което е **пред точката**.

| Как е извикана функцията | Какво е `this` |
|---|---|
| `obj.method()` | `obj` (пред точката) |
| `func()` (отделно, без точка) | `undefined` в строг режим и в модули; глобалният обект (`window`) в стар режим |
| `new Person()` | новосъздаденият обект |
| `func.call(x)`, `func.apply(x)`, `func.bind(x)()` | `x`: задавате го вие |
| Функция в `addEventListener` | елементът, на който е закачена (за `function`, не за стрелка) |
| **Стрелкова функция** | **няма свой `this`:** взема го от мястото, където е написана |

### Пример

```js
globalThis.name = 'Прозорец';       // демо: глобалният обект получава име (в браузър: window.name)

const ana = { name: 'Ана' };
const boris = { name: 'Борис' };
const vera = { name: 'Вера' };

function sayHi() {
    return 'Здравей, аз съм ' + this.name;    // this.name: името на "този", който ме вика
}

ana.sayHi = sayHi;                  // закачаме същата функция като метод на ana

sayHi();                  // 'Здравей, аз съм Прозорец': нищо пред точката → глобалният обект
ana.sayHi();              // 'Здравей, аз съм Ана': пред точката е ana
sayHi.call(boris);        // 'Здравей, аз съм Борис': задаваме this ръчно
ana.sayHi.call(boris);    // 'Здравей, аз съм Борис': call печели над точката
sayHi.apply(vera);        // 'Здравей, аз съм Вера'
```

Една и съща функция дава различен резултат според това, кой я вика.

### Задаваме `this` ръчно: `call`, `apply`, `bind`

```js
function introduce(greeting, punctuation) {
    return `${greeting}, аз съм ${this.name}${punctuation}`;
}

const ana = { name: 'Ана' };

introduce.call(ana, 'Здравей', '!');       // 'Здравей, аз съм Ана!': this, после аргументите един по един
introduce.apply(ana, ['Здравей', '!']);    // същото, но аргументите са в масив

const introduceAna = introduce.bind(ana);  // bind НЕ вика функцията: връща НОВА с постоянен this
introduceAna('Хей', '.');                  // 'Хей, аз съм Ана.'
```

| Метод | Вика ли веднага? | Аргументи |
|---|---|---|
| `call(x, a, b)` | Да | един по един |
| `apply(x, [a, b])` | Да | в масив |
| `bind(x)` | **Не**, връща нова функция | може да се подадат предварително |

### Най-честата грешка: изгубеният `this`

```js
const counter = {
    count: 0,
    increment() {
        this.count++;                         // this трябва да е counter
    }
};

counter.increment();                          // ✅ count е 1

const fn = counter.increment;                 // взимаме функцията БЕЗ обекта
fn();                                         // ❌ пред точката няма нищо: this вече не е counter

setTimeout(counter.increment, 0);             // ❌ същият проблем: setTimeout вика функцията "отделно"
setTimeout(() => counter.increment(), 0);     // ✅ точката е вътре в стрелката
setTimeout(counter.increment.bind(counter), 0);   // ✅ bind заключва this
```

Какво точно ще видите, зависи от случая:
- `fn()` в строг режим или в модул: `TypeError: Cannot read properties of undefined (reading 'count')`. Поне се вижда.
- `fn()` в стар режим и `setTimeout(counter.increment, 0)` в браузъра: **няма грешка**, а тихо се пипа глобална `count` (в `window`) и тя става `NaN`. Това е още по-лошо, защото грешката не се вижда.

> 💡 Когато подавате **метод** като колбек, подавайте го или в стрелка, или с `bind`.

### Стрелковите функции и `this`

Стрелката няма свой `this`: ползва този на мястото, където е написана. Затова е идеална за колбек **вътре в метод**.

```js
const timer = {
    seconds: 5,

    startWithFunction() {
        setTimeout(function () {
            console.log(this.seconds);   // ❌ undefined: това е друга функция със свой this
        }, 0);
    },

    startWithArrow() {
        setTimeout(() => {
            console.log(this.seconds);   // ✅ 5: стрелката взима this от startWithArrow
        }, 0);
    }
};

timer.startWithFunction();
timer.startWithArrow();
```

**Обратното правило:** не пишете **самите методи** на обект като стрелки.

```js
const user = {
    name: 'Ана',
    hello: () => 'Здравей, ' + this.name    // ❌ this тук не е user, а това на външния код
};
```

### `this` в събитията

```js
button.addEventListener('click', function (event) {
    console.log(this === event.currentTarget);   // true: във function this е елементът
});

button.addEventListener('click', event => {
    console.log(this === event.currentTarget);   // false: стрелката няма свой this
    console.log(event.currentTarget);            // ✅ взимайте елемента оттук
});
```

> ✅ **`event.currentTarget` работи и в двата случая,** затова за елемента ползвайте него, не `this`.

### Класическата грешка в браузъра: `Illegal invocation`

Някои вградени функции на браузъра си искат `this`:

```js
const byId = document.getElementById;     // взимаме метода без document

byId('title');                            // ❌ TypeError: Illegal invocation: няма пред точката

byId.call(document, 'title');             // ✅ задаваме this ръчно
const byIdBound = document.getElementById.bind(document);
byIdBound('title');                       // ✅ функция, която винаги ползва document
```

---

## 3. Класове и прототипи

### Прототипна верига

В JavaScript всеки обект има скрита връзка към друг обект: своя **прототип**. Когато търсите свойство, което обектът няма, JavaScript го търси в прототипа, после в прототипа на прототипа, и така нататък. Като при въпрос, на който не знаете отговора: питате по-големия.

```js
const animal = {
    eat() { return 'яде'; }
};

const dog = Object.create(animal);        // нов обект, чийто прототип е animal
dog.bark = function () { return 'бау'; };  // собствен метод на dog

dog.bark();                               // 'бау': намерен в dog
dog.eat();                                // 'яде': няма го в dog, намерен е в прототипа animal
Object.getPrototypeOf(dog) === animal;    // true
```

### Старият запис и новият: един и същ механизъм

Преди 2015 г. обектите „по шаблон" се правеха с конструктор и ръчно закачане на методи към `prototype`. Класовете (ES2015) са **по-удобен запис на същото нещо**.

```js
// ===== ПО-СТАРИЯТ НАЧИН =====
function Person(name) {
    this.name = name;
}
Person.prototype.greet = function () {
    return 'Здравей, аз съм ' + this.name + '.';
};

function Student(name, fn) {
    Person.call(this, name);                         // викаме "родителския" конструктор с нашия this
    this.fn = fn;
}
Student.prototype = Object.create(Person.prototype);    // свързваме веригата
Student.prototype.constructor = Student;
Student.prototype.greet = function () {
    return Person.prototype.greet.call(this) + ' ФН: ' + this.fn;
};
```

```js
// ===== С КЛАСОВЕ =====
class Person {
    constructor(name) {                  // изпълнява се при new Person(...)
        this.name = name;                // this: новосъздаденият обект
    }

    greet() {                            // метод: отива в Person.prototype
        return `Здравей, аз съм ${this.name}.`;
    }
}

class Student extends Person {           // extends: прототипът на Student е Person
    constructor(name, fn) {
        super(name);                     // викаме конструктора на Person
        this.fn = fn;
    }

    greet() {
        return `${super.greet()} ФН: ${this.fn}`;   // super.greet(): методът на родителя
    }
}

const ivan = new Student('Иван', '0MI0600123');
ivan.greet();                // 'Здравей, аз съм Иван. ФН: 0MI0600123'
ivan instanceof Student;     // true
ivan instanceof Person;      // true: Person е в веригата на ivan
typeof Person;               // 'function': под качулката класът е функция
```

**Какво прави `new`:**
1. Създава празен обект.
2. Свързва прототипа му с `Student.prototype`.
3. Вика конструктора с `this` = новия обект.
4. Връща обекта.

### Още възможности на класовете

```js
class Counter {
    #count = 0;                          // # = частно поле: достъпно само вътре в класа
    static created = 0;                  // static: принадлежи на класа, не на обектите

    constructor() {
        Counter.created++;               // броим колко обекта са направени
    }

    increment() {
        this.#count++;
        return this;                     // връщаме обекта, за да може да се верижи
    }

    get value() {                        // getter: чете се като свойство, без ()
        return this.#count;
    }
}

const c = new Counter();
c.increment().increment();               // верижно извикване
c.value;                                 // 2 (без скоби)
Counter.created;                         // 1
// c.#count;                             // ❌ SyntaxError: частно поле, недостъпно отвън
```

> ⚠️ **Класовете са строг режим, и методите им губят `this` като всички други:** подаден като колбек, `clicker.handleClick` вече не знае кой е `clicker`. Решение: стрелка като поле.

```js
class Clicker {
    count = 0;

    handleClick = () => {                // стрелка: this е винаги този обект
        this.count++;
    };
}

const clicker = new Clicker();
button.addEventListener('click', clicker.handleClick);   // ✅ работи, this не се губи
```

> 💡 **Кога клас?** Когато имате данни и поведение, които вървят заедно (игра, потребител, кошница) и искате няколко екземпляра. За една-единствена функция не ви трябва клас.

---

## 4. Как да не замърсяваме глобалния scope: патърни и модули

### Проблемът

Всички обикновени `<script>` файлове на страницата делят **един и същ глобален scope**:

```html
<script src="cart.js"></script>      <!-- var total = 0; -->
<script src="stats.js"></script>     <!-- var total = 'много'; ❌ презаписва total от cart.js -->
```

Колкото повече файлове и библиотеки, толкова по-вероятен е сблъсък на имена.

### Решение 1: обект като „пространство от имена" (namespace)

```js
const shop = {
    items: [],                           // всичко на едно място: shop.items, shop.addItem...
    addItem(item) { this.items.push(item); },
    count() { return this.items.length; }
};

shop.addItem('кафе');
shop.count();                            // 1
// В глобалния scope е само едно име (shop), но items е достъпно отвън: shop.items = null
```

### Решение 2: IIFE: функция, която се вика веднага

```js
(function () {
    const secret = 42;                   // вътре във функцията, не излиза навън
    console.log(secret);                 // 42
})();                                    // скобите в края я викат веднага
// console.log(secret);                  // ❌ ReferenceError
```

IIFE = Immediately Invoked Function Expression. Всичко вътре е в собствен scope.

### Решение 3: „модулен патърн": IIFE + closure

```js
const basket = (function () {
    const items = [];                    // "частна" променлива: достъпна само за двете функции долу

    return {                             // връщаме само това, което искаме да е публично
        addItem(item) { items.push(item); },
        getItemCount() { return items.length; }
    };
})();

basket.addItem('кафе');
basket.addItem('чай');
basket.getItemCount();                   // 2
basket.items;                            // undefined: отвън кошницата не се пипа
```

### Днес: ES модули

Горните три техники са начини да **заобиколим липсата на модули**. Сега езикът си има: всеки файл е модул със собствен scope, а какво да е видимо, казвате с `export` и `import`.

```js
// math.js
const PI = 3.14159;                      // не е exportнато: остава скрито в този файл

export function area(radius) {           // exportнато: достъпно за други файлове
    return PI * radius * radius;
}

export const ROUND = 2;                  // именуван export (може колкото искате)
```

```js
// app.js
import { area, ROUND } from './math.js';   // имената трябва да съвпадат; ./ и .js са задължителни

console.log(area(2).toFixed(ROUND));       // '12.57'
```

```html
<script type="module" src="app.js"></script>
```

| | Обикновен скрипт | Модул (`type="module"`) |
|---|---|---|
| Scope | Общ, глобален | **Собствен за файла** |
| Строг режим | Не (освен ако го включите) | **Винаги** |
| `defer` | Трябва да се напише | **Автоматично** |
| `import` / `export` | Не | Да |
| Изпълнява се | Всеки път, когато е включен | **Веднъж**, дори да е импортиран на много места |

> ⚠️ **Модулите не работят, ако отворите `index.html` директно от диска** (адрес `file:///…`): браузърът ги блокира. Отворете страницата през сървър, например **Live Server**.

### Design patterns, които вече ползвате

| Патърн | Идея | Къде го виждате |
|---|---|---|
| **Module** | Код с публична част и скрити детайли | ES модули, IIFE |
| **Factory** | Функция, която създава и връща обекти | `createCounter()` от раздел 1 |
| **Observer** | Обект „слуша" и реагира, когато нещо се случи | `addEventListener` |
| **Singleton** | Съществува само един екземпляр | Модулът се изпълнява веднъж: всички `import`-и получават един и същ обект |
| **Separation of concerns** | Правилата са отделно от интерфейса | В задачата: `ExpenseStore` (правилата) и `app.js` (страницата) |

---

## 5. `localStorage`: паметта на браузъра

Всичко, което пазите в променливи, изчезва при презареждане. `localStorage` пази данни в браузъра на потребителя, и те остават дори след затваряне.

```js
localStorage.setItem('theme', 'dark');      // записва: (ключ, стойност)
localStorage.getItem('theme');              // 'dark'
localStorage.getItem('няма-такъв');         // null: липсващ ключ
localStorage.removeItem('theme');           // трие един ключ
// localStorage.clear();                    // ⚠️ трие ВСИЧКО за този сайт
```

**Пази само низове.** За обекти и масиви ползвайте JSON:

```js
localStorage.setItem('n', 5);
typeof localStorage.getItem('n');           // 'string': числото е станало текст

const prefs = { theme: 'dark', fontSize: 18 };

localStorage.setItem('prefs', JSON.stringify(prefs));       // обект → JSON текст
const saved = JSON.parse(localStorage.getItem('prefs'));    // JSON текст → обект
```

**Четете внимателно.** Записът може да липсва, да е развален или хранилището да е забранено (например в частен прозорец):

```js
function loadPrefs() {
    try {
        const saved = JSON.parse(localStorage.getItem('prefs'));   // при липса: JSON.parse(null) е null

        return {
            theme: saved?.theme ?? 'light',       // ?.: не гърми при null; ??: стойност по подразбиране
            fontSize: saved?.fontSize ?? 16
        };
    } catch (error) {
        console.warn('Настройките не могат да се заредят:', error);
        return { theme: 'light', fontSize: 16 };  // връщаме стандартни
    }
}
```

| Въпрос | Отговор |
|---|---|
| Къде да го видя? | F12 → **Application** → **Local Storage** (там може да трием и редактираме) |
| Колко място? | Около 5 MB на сайт |
| До кога? | Докато потребителят не го изчисти. **`sessionStorage`** е същото, но се трие със затваряне на таба |
| Кой го вижда? | Само същият сайт (същия адрес и порт) |

> 🔒 **Не пазете в `localStorage` пароли, ключове или лични данни.** Всеки скрипт на страницата може да го прочете, включително злонамерен, вкаран чрез XSS.

---

## 6. Как расте езикът, и какво е станало с jQuery

Много неща, които днес са част от JavaScript, са започнали като библиотеки. Ако общността ги ползва масово, влизат в стандарта.

| Библиотека | Какво е въвела | Вече е в езика като |
|---|---|---|
| Underscore | Работа с колекции | `map`, `filter`, `reduce`, `find` на масивите |
| **jQuery** | Лесно избиране и промяна на елементи | `querySelector`, `classList`, `addEventListener`, `fetch` |
| Prototype | Заключване на `this` | `bind` |
| Dojo | Обещания за асинхронен код | `Promise` |
| CoffeeScript | Кратък синтаксис | стрелкови функции, класове, деструктуриране |

### jQuery: ще го срещнете в стар код

**jQuery** е била най-популярната JS библиотека, и още стои на много сайтове. Нови проекти рядко я ползват, защото браузърите вече имат същото вградено. Ето как се превежда:

| jQuery | Чист JavaScript |
|---|---|
| `$('#my-id')` | `document.querySelector('#my-id')` |
| `$('.item')` | `document.querySelectorAll('.item')` |
| `$(el).text('Здравей')` | `el.textContent = 'Здравей'` |
| `$(el).html('<b>x</b>')` | `el.innerHTML = '<b>x</b>'` ⚠️ само за свой HTML, не от потребител |
| `$(input).val()` | `input.value` |
| `$(el).attr('class', 'my-class')` | `el.className = 'my-class'` или `el.setAttribute('class', 'my-class')` |
| `$(el).css('color', 'red')` | `el.style.color = 'red'` (по-добре чрез клас) |
| `$(el).addClass('a')` | `el.classList.add('a')` |
| `$(el).hide()` / `.show()` | `el.hidden = true` / `el.hidden = false` |
| `$(el).fadeOut(1000)` | CSS `transition` + смяна на клас |
| `$(el).on('click', fn)` | `el.addEventListener('click', fn)` |
| `$.ajax({ url })` | `fetch(url)` |

### Делегиране на събития (event delegation)

jQuery имаше удобен запис, който работи и за елементи, **създадени по-късно**:

```js
$(document).on('click', 'li', logMe);       // jQuery
```

В чист JavaScript идеята е същата: слагате **един** слушател на родителя и проверявате върху какво е кликнато.

```js
const list = document.querySelector('#list');

list.addEventListener('click', event => {
    const item = event.target.closest('li');   // closest: най-близкият li от мястото на клика нагоре (или null)

    if (item === null) {
        return;                                 // клик в списъка, но не върху li
    }

    item.classList.toggle('done');
});

// Нов елемент: работи без нов слушател
const newItem = document.createElement('li');
newItem.textContent = 'Нова задача';
list.append(newItem);
```

> 💡 Един слушател вместо стотици е по-бързо, а нови елементи работят веднага. Това е и пример за **Observer**: родителят „слуша" за събитията на децата си.

---

## 7. Още синтаксис от ES2015 и по-новите версии

Вече познавате `let`, `const`, стрелки, стойности по подразбиране и шаблонни низове. Ето останалото, което ще срещате постоянно.

### Rest и spread: `...`

Три точки значат две различни неща в зависимост от мястото.

**Rest: събира** (в списъка с параметри):

```js
function sum(...numbers) {                  // numbers е масив от всички подадени аргументи
    return numbers.reduce((total, n) => total + n, 0);
}

sum(1, 2, 3);                               // 6
sum();                                      // 0
```

**Spread: разгъва** (при извикване или в масив / обект):

```js
const a = [1, 2];
const b = [...a, 3, 4];                     // [1, 2, 3, 4]: ново копие с добавени елементи
Math.max(...b);                             // 4: същото като Math.max(1, 2, 3, 4)

const student = { name: 'Иван', year: 2 };
const next = { ...student, year: 3 };       // { name: 'Иван', year: 3 }: копие с промяна
student.year;                               // 2: оригиналът не е пипан
```

> ⚠️ **Копието е плитко.** Вложените масиви и обекти се споделят, не се копират:
> ```js
> const original = { name: 'Иван', courses: ['Уеб'] };
> const copy = { ...original };
> copy.courses.push('Бази данни');
> original.courses;                         // ['Уеб', 'Бази данни']: променен е и оригиналът!
> ```

### Деструктуриране

Изважда стойности от обект или масив в променливи с един ред.

```js
const student = { name: 'Иван Петров', fn: '0MI0600123', year: 2 };

const { name, fn } = student;                 // name = 'Иван Петров', fn = '0MI0600123'
const { year: course = 1 } = student;         // преименуване (year → course); 1 е стойност по подразбиране

const [first, , third] = ['а', 'б', 'в'];     // пропускаме втория; first = 'а', third = 'в'
const [firstName, lastName] = 'Иван Петров'.split(' ');   // firstName = 'Иван', lastName = 'Петров'

let p = 1;
let q = 2;
[p, q] = [q, p];                              // размяна без помощна променлива: p = 2, q = 1
```

**В параметри и цикли:**

```js
function printStudent({ name, year = 1 }) {   // функцията получава обект и изважда нужното
    return `${name}, курс ${year}`;
}

printStudent({ name: 'Ана' });                // 'Ана, курс 1'

for (const [key, value] of Object.entries(student)) {   // двойка [ключ, стойност] на всяка обиколка
    console.log(key, value);
}
```

### Безопасен достъп `?.` и стойност по подразбиране `??`

```js
const user = { profile: null };

// user.profile.email;                        // ❌ TypeError: Cannot read properties of null
user.profile?.email;                          // undefined: ?. спира и връща undefined вместо грешка
user.profile?.email ?? 'няма имейл';          // 'няма имейл': ?? взима дясната страна само при null или undefined
```

**Разликата между `??` и `||`:**

```js
0 || 10;        // 10: || смята 0 за "празно" (falsy)
0 ?? 10;        // 0: ?? пита само "null или undefined?"
'' || 'x';      // 'x'
'' ?? 'x';      // ''
```

> ✅ За стойности по подразбиране ползвайте `??`, освен ако нарочно искате да замените и `0`, и `''`.

---

## 8. Promises: асинхронен код

Някои неща траят: заявка към сървъра, таймер, четене на файл. JavaScript **не чака**: продължава със следващите редове, а резултатът се обработва, когато дойде.

### Callback hell: как беше преди

```js
loadUser(1, function (user) {
    loadPosts(user.id, function (posts) {
        loadComments(posts[0].id, function (comments) {
            console.log(comments);          // всяка следваща стъпка е с още едно ниво навътре
        });                                 // и грешките трябва да се обработват на всяко ниво
    });
});
```

### Promise: обещание за резултат

**Promise** е обект, който представя резултат, който още не е готов. Има три състояния:

| Състояние | Значение |
|---|---|
| **pending** | чака се |
| **fulfilled** | успех: има стойност |
| **rejected** | грешка: има причина |

```js
function wait(ms) {
    return new Promise((resolve, reject) => {          // resolve = успех, reject = грешка
        if (ms < 0) {
            reject(new Error('Времето не може да е отрицателно'));
            return;
        }
        setTimeout(() => resolve(`изчаках ${ms} ms`), ms);   // след ms милисекунди казваме "готово"
    });
}

wait(100).then(result => console.log(result));         // след 100 ms: 'изчаках 100 ms'
wait(-1).catch(error => console.log(error.message));   // 'Времето не може да е отрицателно'
```

`.then()` връща **нов** promise, затова стъпките се свързват една след друга, а една `.catch()` в края хваща грешка от всяка:

```js
loadUser(1)
    .then(user => loadPosts(user.id))
    .then(posts => loadComments(posts[0].id))
    .then(comments => console.log(comments))
    .catch(error => console.error('Нещо се обърка:', error))
    .finally(() => console.log('Готово'));              // изпълнява се и при успех, и при грешка
```

### `async` / `await`: същото, четено отгоре надолу

`async` / `await` е по-удобен запис върху същите promises.

```js
async function showComments() {
    try {
        const user = await loadUser(1);                 // чака резултата, преди да мине на следващия ред
        const posts = await loadPosts(user.id);
        const comments = await loadComments(posts[0].id);
        console.log(comments);
    } catch (error) {
        console.error('Нещо се обърка:', error);        // една грешка, едно място
    }
}
```

- `await` може да стои само в `async` функция (или на най-горно ниво в модул).
- `async` функцията **винаги връща promise**.

### Няколко заявки наведнъж: `Promise.all`

Ако заявките не зависят една от друга, не ги чакайте една след друга:

```js
async function loadBoth() {
    const [usersResponse, postsResponse] = await Promise.all([    // стартират едновременно
        fetch('https://jsonplaceholder.typicode.com/users'),
        fetch('https://jsonplaceholder.typicode.com/posts')
    ]);                                                           // чакаме и двете; деструктуриране на резултатите

    const users = await usersResponse.json();
    const posts = await postsResponse.json();
    console.log(users.length, posts.length);                      // 10 100
}
```

### `fetch` с `.then()`

В по-стари примери и уроци ще видите `fetch` така. Същото е като с `await`:

```js
fetch('https://jsonplaceholder.typicode.com/users')
    .then(response => {
        if (!response.ok) {                                   // ❗ fetch НЕ дава грешка при 404 или 500
            throw new Error(`Статус ${response.status}`);
        }
        return response.json();                               // още един promise
    })
    .then(users => console.log(users.length))                 // 10
    .catch(error => console.error('Заявката не успя:', error));
```

> ⚠️ **`fetch` отхвърля promise-а само когато заявката изобщо не е стигнала** (няма интернет, грешен адрес). Отговор със статус 404 или 500 е „успешен" за `fetch`, затова винаги проверявайте `response.ok`.

### Какво ще изведе?

```js
console.log('1');                                    // синхронен код

setTimeout(() => console.log('2'), 0);               // таймер: на опашка

Promise.resolve().then(() => console.log('3'));      // promise: на опашка

console.log('4');                                    // синхронен код
```

<details>
<summary>Отговор</summary>

`1`, `4`, `3`, `2`.

1. Първо се изпълнява **целият синхронен код** (`1`, `4`).
2. После обещанията, които са готови (`3`).
3. Накрая таймерите (`2`), дори да са със закъснение 0.

Затова кодът след `await` **никога** не се изпълнява веднага, дори promise-ът да е готов.

</details>

---

## 9. Node.js: JavaScript извън браузъра

**Node.js** изпълнява JavaScript директно на компютъра, без браузър. Двигателят е същият (V8, като в Chrome), но вместо `document` и `window` има файлове, мрежа и процеси.

| | Браузър | Node.js |
|---|---|---|
| Има | `document`, `window`, DOM, `localStorage` | файловата система, мрежата, процесите |
| Няма | достъп до файловете на компютъра | `document`, `window` |
| Типична работа | интерфейс | сървъри, скриптове, инструменти за разработка |

### Инсталиране

- Най-лесно: инсталатор от **nodejs.org**, версията **LTS** (дългосрочна поддръжка).
- Или от терминала: Windows `winget install OpenJS.NodeJS.LTS`, macOS `brew install node`. За Linux пакетите на дистрибуцията често са стари: ползвайте nodejs.org или инструмент за версии като **nvm**.

Проверка (в нов терминал):

```
node -v
npm -v
```

### Пускане на код

Файл `hello.js`:

```js
console.log('Здравей от Node!');
console.log(process.argv.slice(2));    // аргументите от командния ред (първите два са служебни)
```

```
node hello.js Ана Борис
```

```
Здравей от Node!
[ 'Ана', 'Борис' ]
```

Само `node` без файл отваря **REPL**: пишете ред, виждате резултата, както в конзолата на браузъра.

### Четене на файл

Файл `read.mjs` (`.mjs` казва на Node, че това е ES модул):

```js
import { readFile } from 'node:fs/promises';        // вграден модул на Node

const text = await readFile('data.json', 'utf8');   // await на най-горно ниво: допустимо в модул
const data = JSON.parse(text);                      // JSON текст → обект
console.log(data.length);
```

### Малък уеб сървър

Файл `server.mjs`:

```js
import { createServer } from 'node:http';

const server = createServer((request, response) => {      // функцията се вика при всяка заявка
    response.writeHead(200, { 'Content-Type': 'text/plain; charset=utf-8' });
    response.end('Здравей от Node!');                     // тялото на отговора
});

server.listen(3000, () => console.log('Отворете http://localhost:3000'));
```

```
node server.mjs
```

Отворете адреса в браузъра. Спира се с **Ctrl + C**.

> 💡 Сравнете: с PHP сървърът беше `php -S localhost:8000`, а кодът се изпълняваше **при всяка заявка към файл**. В Node вие сами пишете сървъра и той работи непрекъснато като програма.

### npm: пакети

**npm** идва с Node и е най-големият склад с JavaScript библиотеки.

```
npm init -y             # създава package.json: описание на проекта и зависимостите му
npm install express     # сваля пакета в папка node_modules и го записва в package.json
```

- **`package.json`** описва проекта. Той се качва в git.
- **`node_modules`** е огромна папка с изтеглените пакети. **Не се качва в git** (`node_modules` отива в `.gitignore`): `npm install` я връща от `package.json`.
- **`npx`** пуска пакет без инсталиране за постоянно.

Същият сървър с **Express**, най-популярната библиотека за Node сървъри:

```js
import express from 'express';

const app = express();

app.get('/', (request, response) => {              // отговаря на GET заявка към адрес /
    response.send('Здравей от Express!');
});

app.listen(3000);
```

(За `import` в `.js` файл добавете `"type": "module"` в `package.json`, или назовете файла `.mjs`.)

---

## 10. Поддръжка на браузърите, polyfill и транспайлър

Кой браузър какво поддържа, се проверява на **caniuse.com** и в таблиците за съвместимост в най-долната част на страниците на **MDN**.

**Днешната реалност:** ES2015 и всичко по-ново от лекциите (`let`, стрелки, класове, модули, `fetch`, `async`, `?.`, `??`) работи във всички съвременни браузъри. Internet Explorer 11, заради който сме писали на стар синтаксис, е изведен от поддръжка от Microsoft през юни 2022 г.

Все пак има два инструмента, за които трябва да знаете, защото са част от почти всеки голям проект:

| Инструмент | За какво | Пример |
|---|---|---|
| **Polyfill** | Липсва *функция или обект* и може да се напише със стар JavaScript: добавяме нейна имплементация | `Promise`, `fetch` за стари браузъри (библиотека **core-js**) |
| **Транспайлър** | Липсва *синтаксис* и не може да се „допише": скрипт **превежда** кода в по-стар | `class`, `=>`, `?.` → еквивалент със `function` |

Най-известният транспайлър е **Babel**. Целта му се задава със списък на браузърите, които искате да поддържате (`targets`).

### Демо с Babel

1. Празна папка, в нея:

```
npm init -y
npm install --save-dev @babel/core @babel/cli @babel/preset-env
mkdir src dist
```

(`--save-dev`: нужен е само докато разработвате.)

2. Файл `src/main.js` със съвременен код:

```js
class Person {
    constructor(name) {
        this.name = name;
    }

    greet() {
        return `Здравей, ${this.name}!`;
    }
}

const double = numbers => numbers.map(n => n * 2);

console.log(new Person('Ана').greet(), double([1, 2, 3]));
```

3. Файл `babel.config.json` в основата на папката:

```json
{
    "presets": [
        ["@babel/preset-env", { "targets": { "ie": "11" } }]
    ]
}
```

(`targets` е нарочно най-старият браузър, за да се види голяма разлика.)

4. Добавете в `package.json` в раздела `scripts`: `"build": "babel src --out-dir dist"`, и пуснете:

```
npm run build
node dist/main.js
```

Отворете `dist/main.js`: класът е станал функция, стрелките са станали `function`, шаблонният низ е станал `.concat()`. Резултатът от `node dist/main.js` е същият: `Здравей, Ана! [ 2, 4, 6 ]`.

> 💡 Онлайн вариант без инсталиране: **babeljs.io/repl**.

> 💡 В реалните проекти превеждането рядко се пуска на ръка. Инструменти като **Vite** вършат същата работа (превеждат новия синтаксис за избраните браузъри) и сглобяват модулите в един файл (bundling), а вие само пишете `npm run build`. **TypeScript**, JavaScript със типове, който много екипи ползват днес, също се „транспайлва" до обикновен JavaScript.

---

## 11. Библиотеки и frameworks

Колкото по-голямо е приложението, толкова повече код е само за това да се синхронизира екранът с данните. Вече го правите на ръка: променяте масива `todos`, после викате `render()`. Frameworks правят точно това автоматично.

> **UI = функция(състояние).** Описвате как изглежда страницата при дадено състояние, а библиотеката сама обновява само това, което се е променило. Вашият `render()` е същата идея, написана на ръка.

| Framework / библиотека | Накратко |
|---|---|
| **React** | Компоненти, описани в JavaScript (JSX). Най-разпространен. |
| **Vue** | Компоненти с шаблони, близки до HTML. Лесен вход. |
| **Angular** | Пълна платформа с TypeScript, от Google. |
| **Svelte** | Компилира компонентите до чист JavaScript още при сглобяването, затова към браузъра отива малко код. |

Ще срещнете и по-стари: **AngularJS** (1.x, различен от Angular, и спрян от поддръжка от 2021), **Backbone**, **Knockout**, **Ember**.

**Други често ползвани библиотеки** решават един конкретен проблем: **Chart.js** (графики), **Leaflet** (карти), **date-fns** (дати), **Express** (Node сървър, от раздел 9).

> ✅ **Съвет:** преди frameworks научете основите без тях, както правим тук. Който разбира DOM, събития, scope и `this`, учи всеки framework за дни, а не за месеци. Ето защо задачата долу е **без библиотеки**.

---

# Част 2: Задача

## Разходи

**Цел:** упражнение на масиви и обекти, DOM и делегиране на събития, деструктуриране, `?.` / `??`, `localStorage`, класове и модули, `fetch` с `async` / `await`, форматиране с `Intl`.

Ще направите приложение за следене на личните разходи: от такива, които наистина се ползват. Записвате разход (описание, сума, категория, дата), виждате списък и обща сума, филтрирате по категория, виждате накъде отиват парите, а данните остават и след затваряне на браузъра.

Задачата е на **итерации**: всяка надгражда предишната и завършва с работещо приложение. Не продължавайте към следващата, преди текущата да работи.

Започнете с три файла: `index.html`, `style.css` и `app.js`, свързан с `<script src="app.js" defer></script>`.

### Как изглеждат данните

Всеки разход е обект:

```js
{ id: 1, description: 'Кафе', amountCents: 250, category: 'Храна', date: '2026-12-10' }
```

- **`amountCents`: сумата в центове, като цяло число.** 2,50 € се пази като `250`. Така няма грешки от рода на `0.1 + 0.2 = 0.30000000000000004`: при целите числа `10 + 20` е точно `30`. Евро се получават чак при показване: `cents / 100`.
- **`date`: текст във формат `ГГГГ-ММ-ДД`.** Точно това дава `<input type="date">`, а такива текстове се подреждат правилно и като обикновени низове.
- **`id`: уникален номер,** по който се изтрива разход.

---

### Итерация 1: Добавяне и списък

- Форма с **описание** (текст), **сума в €** (число), **категория** (`<select>`) и **дата** (по подразбиране днешната).
- Категориите са масив `CATEGORIES` в JavaScript (`Храна`, `Транспорт`, `Сметки`, `Забавление`, `Друго`), а менюто се пълни от него.
- Бутонът **„Добави"** добавя разхода. След това формата се чисти (датата отново е днешната) и фокусът отива на полето за описание.
- Разходите са в `<table>`: дата, описание, категория, сума. **Най-новите са първи.** Сумите се показват като `12,50 €`, датите като `04.12.2026 г.`
- Над или под таблицата: `Общо: 2,80 €`. Когато няма разходи, в таблицата пише `Още няма разходи.`
- **Валидация:** описание, празно или само от интервали, и сума, не по-голяма от 0, се отказват със съобщение **на страницата**.

> 💡 Пазете разходите в **масив** и направете функция `render()`, която показва страницата по него: променяте данните, после рисувате.
>
> 💡 Форматирайте с `Intl`: `new Intl.NumberFormat('bg-BG', { style: 'currency', currency: 'EUR' })` и `new Intl.DateTimeFormat('bg-BG', …)`. Не слагайте ръчно `€` и точки.
>
> 💡 Сумата от полето е `input.valueAsNumber`. В центове: `Math.round(сума * 100)`. Защо `Math.round`? Опитайте `0.29 * 100` в конзолата.
>
> ⚠️ Днешната дата **не** е `new Date().toISOString().slice(0, 10)`: тази дата е в UTC, и между 00:00 и 03:00 у нас е вчерашна. Сглобете я от `getFullYear()`, `getMonth() + 1` и `getDate()` (с `padStart(2, '0')`).
>
> 💡 Подредба: `[...expenses].sort(…)`. Копието е нужно, защото `sort` променя масива. Датите са текстове във формат `ГГГГ-ММ-ДД`, затова `b.date.localeCompare(a.date)` ги подрежда по дата. За равни дати слагайте по-късно добавения първи.
>
> ⚠️ Описанието е въведено от потребител: показвайте го с `textContent`, **не** с `innerHTML` (XSS).

**Проверете с тези данни:**

| Добавете (описание, сума, категория, дата) | Очаквано |
|---|---|
| `Кафе`, 2,50, Храна, 10.12.2026 | ред в таблицата |
| `<b>x</b>`, 0,10, Транспорт, 12.12.2026 | описанието се вижда **като текст** `<b>x</b>`, без удебеляване |
| `Вода`, 0,20, Храна, 12.12.2026 | подредба: Вода, `<b>x</b>`, Кафе. Общо: **2,80 €** |
| описание само от интервали | съобщение, нищо не се добавя |

**Готово, когато:** горните данни дават точно тази таблица и `Общо: 2,80 €`.

---

### Итерация 2: Изтриване и филтър

- Всеки ред има бутон **„Изтрий"**. За екранните четци името му казва кой разход изтрива (`Изтрий: Кафе`).
- Падащо меню **„Покажи"**: `Всички категории` или една категория. **Таблицата и общата сума** следват избора. При филтър пише `Общо за „Храна": 2,70 €`.
- Празният списък има две различни съобщения: `Още няма разходи.` (изобщо няма) и `Няма разходи в тази категория.` (има, но не в избраната).

> 💡 **Делегиране на събития** (раздел 6): сложете **един** слушател на `<tbody>`, а не по един на всеки бутон. Така работи и за редове, които ще бъдат добавени по-късно.
> ```js
> const button = event.target.closest('button[data-id]');
> ```
>
> 💡 Номерът на разхода сложете в `data-id` на бутона. `button.dataset.id` е **текст**, а `id` в данните е число: преобразувайте с `Number(…)`.
>
> 💡 Изтриването е `expenses.filter(…)`: оставяте всички разходи, **освен** този с дадения `id`.
>
> ⚠️ Без `alert()` и `confirm()`.

**Готово, когато:** при избрана категория „Храна" изтриване на ред обновява таблицата и общата сума, и **ред, добавен след зареждането на страницата**, също се трие.

---

### Итерация 3: По категории и запазване

- Нова секция **„По категории"**. За всяка категория, в която има разходи: име, лента `<meter>`, сума и дял, например `2,70 € · 96%`. Най-голямата сума е първа. Секцията е за **всички** разходи, независимо от филтъра.
- Разходите се пазят в **`localStorage`** и оцеляват след презареждане, както при добавяне, така и при изтриване.
- Липсващ, развален или подменен запис **не чупи** приложението: започва се с празен списък, а невалидните елементи се пропускат. В конзолата няма грешки.

> 💡 `localStorage` пази само текст: `JSON.stringify` при запис и `JSON.parse` при четене (раздел 5), в `try` / `catch`. След `JSON.parse` проверете с `Array.isArray(…)`, че е масив, и че всеки елемент има нужните полета и типове (`typeof`, `Number.isInteger`). Тук помага `?.`: `item?.id` не гърми, когато `item` е `null`.
>
> 💡 Събирането по категории: `totals[category] = (totals[category] ?? 0) + amountCents`. `?? 0` покрива първия разход в категорията.
>
> 💡 `Object.entries(totals)` връща двойки `[категория, сума]`. Подредба по сума: `.sort(([, a], [, b]) => b - a)`: деструктуриране в параметрите, с пропуснат първи елемент.
>
> 💡 Проценти: `new Intl.NumberFormat('bg-BG', { style: 'percent', maximumFractionDigits: 0 })`.
>
> 💡 **F12 → Application → Local Storage** показва какво е записано. Опитайте да го развалите на ръка (например `{развален`), и презаредете.

**Готово, когато:**
- данните от проверката в итерация 1 дават `Храна: 2,70 € · 96%` и `Транспорт: 0,10 € · 4%`;
- след презареждане всичко си е на място;
- след ръчно развален запис страницата показва празен списък и няма грешка в конзолата.

---

### Итерация 4: Класове и модули

Сега кодът е смес от данни, правила и работа със страницата. Разделете ги.

- **`format.js`:** функциите за форматиране и числата: `toCents`, `formatMoney`, `formatPercent`, `formatDate`, `todayISO`.
- **`expense-store.js`:** `export class ExpenseStore` с данните и правилата, **без нито една дума за страницата** (`document`).
  - `constructor(storage)`: хранилището се **подава отвън** (по подразбиране `localStorage`).
  - `all`: getter, който връща **копие** на списъка.
  - `add({ description, amountCents, category, date })`: добавя и връща разхода. При невалидни данни хвърля `RangeError`.
  - `remove(id)`: връща `true`, ако има такъв разход и е изтрит.
  - `list(category = '')`: разходите (само от една категория, ако е зададена), най-новите първи.
  - `total(category = '')`: обща сума в центове.
  - `totalsByCategory()`: масив от двойки `[категория, центове]`, най-голямата сума първа.
  - данните са в **частно поле** `#expenses`.
- **`app.js`:** само страницата. Създава `new ExpenseStore()`, чете от него и рисува.
- В `index.html` скриптът е `<script type="module" src="app.js"></script>`.

> ⚠️ Модулите не работят от `file:///`. Отваряйте през **Live Server**.
>
> 💡 **Защо хранилището се подава отвън?** В Node няма `localStorage`. Когато класът го получава като параметър, в Node му давате „фалшиво" хранилище и го проверявате без браузър. Така правилата се тестват отделно от страницата.
>
> 💡 `add` е последната защита на данните. Валидацията за потребителя (съобщенията на страницата) си остава в `app.js`.

**Готово, когато:** приложението се държи **точно както преди**, а във `format.js` и `expense-store.js` няма `document`. Бонус проба в терминала, **без браузър**, в папката с `expense-store.js`:

```
node --input-type=module -e "import { ExpenseStore } from './expense-store.js'; const s = new ExpenseStore({ getItem: () => null, setItem() {} }); s.add({ description: 'Кафе', amountCents: 250, category: 'Храна', date: '2026-12-14' }); console.log(s.total())"
```

Трябва да се изпише `250`. Правилата работят навсякъде, където работи JavaScript.

---

### Итерация 5 (бонус): Категории от сървъра

До тук категориите са в кода. Нека идват от файл, както биха идвали от сървър.

- Файл **`categories.json`** с масив от текстове, например `["Храна", "Транспорт", "Сметки", "Забавление", "Здраве", "Друго"]`.
- При старт приложението го зарежда с **`fetch`** и `async` / `await`. С него се пълнят и менюто във формата, и филтърът.
- **Докато се зарежда:** `Зареждане на категориите…`, а бутонът „Добави" е изключен.
- **При грешка** (липсващ файл, мрежа, неправилно съдържание): `Категориите не можаха да се заредят. Ползвам стандартните.` Приложението използва вграден списък и **продължава да работи**.
- Списъкът с разходи се показва **веднага**, без да чака `fetch`.

> 💡 `fetch` **не** дава грешка при 404 и 500: проверете `response.ok` (раздел 8). Проверете и че съдържанието е непразен масив от текстове, защото файлът може да е променен.
>
> 💡 Сложете зареждането в отделен модул (`categories.js`) и стартирайте от `async function init()`.
>
> 💡 Опитайте: добавете категория във файла и презаредете; преименувайте файла (грешка); в **F12 → Network** сложете **Offline** или забавяне и вижте съобщението за зареждане.
>
> ★ **Предизвикателство:** покажете общата сума и в друга валута, с курс от безплатен API за валути (например Frankfurter). Прочетете документацията му, обработете грешките и не блокирайте страницата, докато чакате курса.

**Готово, когато:** с работещ файл менюто има категориите от него, а когато го преименувате, се показва съобщението за грешка, и приложението пак добавя разходи.

---

**Забележки за всички итерации:**
- Без `alert()` и `confirm()`: съобщенията са на страницата.
- Без библиотеки и frameworks: само чист JavaScript.
- Текстът в страницата се слага с `textContent`.
- Отворете страницата през **Live Server**. Модулите и `fetch` на файл не работят от `file:///`.

---

## Ресурси

- 📚 Справочник за JavaScript (MDN): https://developer.mozilla.org/en-US/docs/Web/JavaScript
- 📚 Форматиране на числа и дати (`Intl`, MDN): https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Global_Objects/Intl
- 📚 Модули (MDN): https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Modules
- 📚 Съвременен учебник по JavaScript: https://javascript.info
- 📚 Node.js: https://nodejs.org
- 🧪 Поддръжка на функции в браузърите: https://caniuse.com
- 🧪 Babel онлайн: https://babeljs.io/repl
- 🧪 Тестов сървър с примерни данни: https://jsonplaceholder.typicode.com
