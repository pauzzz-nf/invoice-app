# Invoice App Upgrade Plan

## Current State
Laravel 12 + Filament 3 + Docker. Models: Client, Invoice, InvoiceItem, Payment, Product, InvoiceSequence. Domain layer with InvoiceNumberGenerator and DownloadInvoicePdfAction.

## Issues Found

### Bugs
1. **Invoice balance N+1** — `$this->payments->sum('amount')` loads all payments on every access
2. **ItemsRelationManager incomplete** — only shows description, missing qty/price/subtotal
3. **Product select `Product::all()`** — loads ALL products into memory, should use lazy loading
4. **Signed URL no expiry** — security risk, URLs valid forever
5. **Invoice number no DB transaction** — `lockForUpdate()` without `DB::transaction()` wrapper

### Security
6. **`$guarded = []` on all models** — mass assignment vulnerability, should use `$fillable`
7. **No policies** — any authenticated user can CRUD anything
8. **No rate limiting** on public verify route

### Best Practices Missing
9. **No DB indexes** on status, client_id, invoice_number
10. **No transaction** for invoice creation with items
11. **No email sending** — invoices can't be emailed to clients
12. **No Filament filters/bulk actions** on list view
13. **No tax/discount support** on invoice items

## Plan (grouped by priority)

### Phase 1: Security & Correctness (Critical)
1. Add `$fillable` to all models, remove `$guarded = []`
2. Add DB indexes via new migration
3. Wrap invoice number generation in `DB::transaction()`
4. Add expiration to signed URLs (7 days)
5. Create `InvoicePolicy` for authorization

### Phase 2: Data Integrity
6. Add `tax_rate` and `discount` columns to `invoice_items` migration
7. Recalculate subtotal with tax/discount in Filament form
8. Fix ItemsRelationManager to show all columns
9. Fix Product select to use `->searchable()->preload()` instead of `Product::all()`
10. Optimize `getBalanceAttribute` with aggregate query

### Phase 3: Features
11. Add email sending action (Mailable + Filament action)
12. Add Filament filters (by status, date range) and bulk actions
13. Add dashboard widget (recent invoices, revenue summary)

### Phase 4: Polish
14. Add Filament form validation with proper rules
15. Improve PDF template (add tax/discount columns, payment history)

## Files to Create/Modify
- `app/Models/*.php` — add $fillable
- `database/migrations/xxxx_add_indexes_and_tax_columns.php` — new migration
- `app/Domain/Invoices/Services/InvoiceNumberGenerator.php` — wrap in transaction
- `app/Filament/Resources/InvoiceResource.php` — fix form, add filters, bulk actions
- `app/Filament/Resources/InvoiceResource/RelationManagers/ItemsRelationManager.php` — complete form
- `app/Filament/Resources/InvoiceResource/RelationManagers/PaymentsRelationManager.php` — add validation
- `app/Policies/InvoicePolicy.php` — new
- `app/Mail/InvoiceMail.php` — new
- `resources/views/pdf/invoice.blade.php` — update template
