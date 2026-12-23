# ADR-002: Order Prices Are Calculated by the Server

- **Status**: Proposed
- **Date**: 2026-12-23

## Context

`POST /api/v1/orders` stored the product names and prices sent by the browser, so anyone could order at a price of their choice. The stored total also left out the delivery fee and TVA shown at checkout.

## Decision

- The API accepts product ids and quantities. Names and prices come from the `Product` module; values sent by the client are ignored.
- An unknown product rejects the whole order with a 422.
- `OrderPricing` adds delivery (1,000 DA, free above 25,000 DA) and 19% TVA. `subtotal`, `shipping_fee`, `tax_amount` and `total_amount` are stored on the order.
- The Order module reads prices through `ProductCatalogInterface`, and Deptrac allows it to depend only on that contract and its DTO.
- Amounts are whole centimes in the API.

## Consequences

- The cart and checkout pages repeat the rules to show an estimate. If a rule changes, change `OrderPricing` and those two pages together; the confirmation always shows the server's total.
- Orders placed before this change keep their items-only total, with delivery and TVA stored as 0.
- Stock is still not checked or reserved by the API.
