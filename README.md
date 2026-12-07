# Merchant Catalogue API

Small **Symfony 7** multi-merchant product catalogue (PHP 8.3+, PostgreSQL, Doctrine).

Every request is scoped to one merchant via the `X-Api-Key` header. Merchants cannot list or change each other's products or stock.

## Quick start (one command)

```bash
docker compose up --build
```

API: [http://localhost:8000](http://localhost:8000)

Demo keys (loaded by fixtures on startup):

| Merchant        | `X-Api-Key`              |
|-----------------|--------------------------|
| Acme Retail     | `merchant-a-demo-key-001` |
| Beta Supplies   | `merchant-b-demo-key-002` |

## API

### `GET /api/products`

List the authenticated merchant's products with total stock across warehouses.

Query params: `page` (default `1`), `limit` (default `20`, max `100`).

```bash
curl -s -H "X-Api-Key: merchant-a-demo-key-001" \
  "http://localhost:8000/api/products?page=1&limit=20"
```

### `PATCH /api/products/{sku}/stock`

Set stock quantity for one warehouse (creates the warehouse row if missing).

```bash
curl -s -X PATCH \
  -H "X-Api-Key: merchant-a-demo-key-001" \
  -H "Content-Type: application/json" \
  -d '{"warehouseCode":"DXB-01","quantity":42}' \
  "http://localhost:8000/api/products/SKU-TEA-001/stock"
```

### Auth errors

Missing/invalid API key → `401`. SKU not owned by the merchant → `404`.

## Try the API

Import `postman/merchant-catalogue.postman_collection.json` into Postman. The collection calls `http://localhost:8000` with the two demo keys above, including the case where one merchant is denied the other's SKU.

## Tests

Integration tests run against **real PostgreSQL** and prove merchant isolation (list + stock update).

```bash
docker compose up -d db
docker compose run --rm test
```

## Design notes

- **Merchant** owns products; **Product** has SKU/name/prices; **Stock** is quantity per warehouse.
- Isolation is enforced in the repository/service layer by always filtering on the authenticated `Merchant` from the security token — never trusting a merchant id from the client.
- SKUs are unique **per merchant**, so the same SKU string may exist for two merchants without leaking data.

## Written part

See [docs/first-two-weeks.md](docs/first-two-weeks.md) (taking over a large modular Symfony monolith).
