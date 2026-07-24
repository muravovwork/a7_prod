# Промпт для разработки публичного фронта A7 (Vue 3)

Скопируйте блок ниже в **новый Agent-чат** в Cursor (проект `a7_prod`). Перед запуском: `./app.sh up-dev`, API доступен, в `/etc/hosts` прописаны `a7.local` и `api.a7.local`.

---

## Текст промпта (копировать отсюда)

```
Ты — senior frontend-разработчик. Реализуй MVP публичного сайта аренды коммерческой недвижимости в репозитории `/home/alexey/a7_prod/frontend`.

### Обязательно: подключи скиллы Cursor

Перед началом работы **прочитай и строго следуй** (в указанном порядке при проектировании UI):

1. `~/.cursor/skills/taste-cursor/SKILL.md` — Design Read, анти-штампы, визуальная иерархия, без «AI slop».
2. `~/.cursor/skills/impeccable-cursor/SKILL.md` — дизайн-система, типографика, сетка, spacing, доступность. Для setup запусти из корня `a7_prod`:
   `node .cursor/skills/impeccable-cursor/scripts/context.mjs` (если нет PRODUCT.md — создай краткий `frontend/PRODUCT.md` под B2B-аренду коммерческой недвижимости).
3. `~/.cursor/skills/emil-design-eng/SKILL.md` — motion: spring-переходы, микровзаимодействия, **не** перегружать анимациями деловой каталог.

**Design Read (выведи одной строкой в начале ответа):** B2B / доверие / коммерческая аренда / каталог как продукт — спокойный premium, не стартап-градиент, не glassmorphism, не Inter+фиолетовый шаблон.

### Продукт и ограничения (ТЗ MVP)

- Только **аренда коммерческой** недвижимости (не продажа, не ЛК).
- **Все динамические данные** — только из API (`VITE_API_BASE_URL`), без захардкоженных объектов/новостей в прод-коде. Допустимы skeleton/empty states.
- Язык интерфейса: **русский**.
- Документы в репо: `KP_TZ_domain_business.md`, `docs/BACKEND.md`.

### Стек

- Vue 3 + TypeScript + Vite (уже инициализирован в `frontend/`).
- Добавь: `vue-router`, `@vueuse/core` (по необходимости), без тяжёлого UI-kit — свой дизайн по скиллам.
- Стили: CSS variables / один модуль дизайн-токенов (OKLCH приветствуется, см. impeccable).
- Карты: **Яндекс.Карты** (компонент-обёртка, ключ из `VITE_YANDEX_MAPS_API_KEY` — заглушка если нет ключа).
- SEO: `@unhead/vue` или ручной `useHead` для title/description/canonical.

### API

База: `import.meta.env.VITE_API_BASE_URL` → `http://api.a7.local:18080/api`

| Метод | Путь | Назначение |
|-------|------|------------|
| GET | `/health` | проверка |
| GET | `/main-page` | hero, advantages, featured_properties, partners, contact_widget |
| GET | `/properties` | каталог (`city`, `district`, `property_type`, `area_min`, `area_max`, `sort`, `page`) |
| GET | `/properties/{slug}` | карточка + `similar` |
| GET | `/facets` | фильтры |
| GET | `/news`, `/news/{slug}` | новости |
| GET | `/partners` | партнёры |
| GET | `/pages/{slug}` | `about`, `contacts`, `privacy` |
| POST | `/leads` | лиды JSON: `name`, `phone`, `email?`, `comment?`, `source`, `page_url?`, `property_id?`, `consent: true` |

Обработка ошибок API: показывать `error` / поля `errors` из JSON. Учитывать 429 (rate limit).

Создай `frontend/src/api/client.ts` (fetch wrapper), типы в `frontend/src/types/`.

### Маршруты (vue-router)

- `/` — главная
- `/catalog` — каталог (query = состояние фильтров, синхрон с Hero)
- `/property/:slug` — объект
- `/news`, `/news/:slug`
- `/about`, `/contacts`, `/privacy`
- `/:pathMatch(.*)*` — 404
- Статика: `public/robots.txt`, `public/sitemap.xml` (базовый шаблон или генерация из API при build — минимум заглушки по ТЗ)

### Сквозной layout (FR-PUB-001…008)

- `AppHeader`: логотип → `/`, меню (Каталог, Новости, О компании, Контакты), burger ≤768px, active route.
- `AppFooter`: телефон/email из API contacts или main-page, ссылка на `/privacy`, ©.
- Скелетоны при загрузке, пустые/ошибочные состояния (FR-PUB-004, 005).
- Формы: валидация, чекбокс политики, anti double-submit, success/error.
- a11y: focus visible, labels, FAB `aria-label`.

### FAB (FR-PUB-010…013)

Данные из `GET /main-page` → `data.contact_widget` (или отдельный endpoint если есть). Показывать только если `is_visible` и есть фото. Модалка с формой, `source: "fab"`, Escape / click outside.

### Страницы (ключевое)

**Главная:** Hero (тексты API) + фильтр (улица, город/район из facets, площадь range, «Применить» → `/catalog?...`). Подборка 3–6 объектов, партнёры, преимущества, CTA/форма лида.

**Каталог:** sidebar фильтры (desktop) / sheet (mobile), facets, счётчик, сортировка, пагинация, карточки → slug.

**Объект:** галерея, шапка, описание (безопасный HTML — `v-html` только если API отдаёт санитизированный контент), характеристики, **карта 1 метка**, форма интереса (`source: "property"`, `property_id`), блок **«Похожие»**.

**Новости, О компании, Контакты (форма), Политика** — контент с API.

### Анимации (emil-design-eng)

- Hover карточек каталога, открытие модалки FAB, переходы страниц — лёгкие spring/ease, duration умеренные.
- `prefers-reduced-motion` — отключать декоративное движение.
- Не анимировать списки при каждом фильтре так, чтобы мешать поиску.

### Структура кода (создай)

```
frontend/src/
  api/
  components/   # layout, ui, property, forms, fab
  composables/
  pages/
  router/
  styles/       # tokens.css, base.css
  types/
  utils/
```

### Критерии готовности (проверь сам)

- AC-01: все маршруты из ТЗ, навигация без битых ссылок.
- AC-02: каталог — фильтры из facets, URL query, пагинация.
- AC-03: карточка — галерея, карта, похожие, форма.
- AC-04: главная — hero→catalog, подборка, партнёры, FAB.
- AC-05: лиды с главной/контактов/FAB/объекта → POST, UX успех/ошибка.
- AC-08: meta title/description на ключевых страницах.
- AC-09: адаптив 360 / 768 / 1280 без критических поломок.

### Не делать

- Не трогать `admin/` и `api/` PHP без необходимости.
- Не использовать mock-данные объектов вместо API.
- Не ставить Tailwind по умолчанию без согласования с дизайн-токенами impeccable.
- Не делать личный кабинет и раздел продажи.

### Порядок реализации

1. Роутер, layout, токены, API client.
2. Главная + каталог + карточка (ядро).
3. Формы лидов + FAB.
4. Новости и статические страницы.
5. SEO, robots, sitemap, полировка и reduced-motion.

Работай итеративно: после каждого этапа — `npm run build` без ошибок. В конце кратко перечисли созданные файлы и как проверить (`npm run dev`, URL http://localhost:15173).
```

---

## После вставки промпта

1. Убедитесь, что скиллы на месте:  
   `ls ~/.cursor/skills/{emil-design-eng,impeccable-cursor,taste-cursor}/SKILL.md`
2. Для Impeccable в проекте (опционально):  
   `ln -sfn ~/.cursor/skills/impeccable/.cursor/skills/impeccable ~/a7_prod/.cursor/skills/impeccable`
3. `cp frontend/.env.example frontend/.env` и задайте `VITE_API_BASE_URL=http://api.a7.local:18080/api`
