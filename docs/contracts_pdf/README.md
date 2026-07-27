# PDF-документы для подписания

Сформированы из markdown-исходников проекта в формальном стиле A4 (поля под подпись и печать, нумерация страниц).

| Файл | Содержание |
|------|------------|
| [Dogovor_razrabotka_portal_MVP.pdf](Dogovor_razrabotka_portal_MVP.pdf) | Договор |
| [KP_commercial_proposal_domain_business.pdf](KP_commercial_proposal_domain_business.pdf) | Коммерческое предложение |
| [KP_TZ_domain_business.pdf](KP_TZ_domain_business.pdf) | Техническое задание (Приложение № 1) |

Пересборка:

```bash
python3 scripts/md_to_contract_pdf.py
```

Требуется пакет `markdown` и `weasyprint` (или LibreOffice `soffice` как запасной конвертер).
