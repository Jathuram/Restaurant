# Restaurant365 — Architecture & ER Diagrams

## System Workflow
```mermaid
flowchart LR
    Customer["Customer (QR / Digital Menu)"] --> OrderSvc["OrderService (DB Transaction)"]
    POS["POS Terminal"] --> OrderSvc
    Waiter["Waiter Panel"] --> OrderSvc
    OrderSvc --> KDS["Kitchen Display System (KDS)"]
    OrderSvc --> Inv["InventoryService (Idempotent Deduction)"]
    KDS -->|Ready| Waiter
    OrderSvc --> Pay["PaymentService (Invoice / Mixed / Refund)"]
    Pay --> Shift["Cashier Shift Reconciliation"]
    Pay --> Print["Print Layer (80mm / 58mm / KOT / A4 PDF)"]
    OrderSvc --> Reports["Reports & Analytics (CSV / PDF)"]
```

## Simplified Core ER Diagram
```mermaid
erDiagram
    BRANCHES ||--o{ USERS : assigns
    BRANCHES ||--o{ DINING_AREAS : contains
    DINING_AREAS ||--o{ RESTAURANT_TABLES : has
    BRANCHES ||--o{ ORDERS : processes
    RESTAURANT_TABLES ||--o{ ORDERS : seats
    CUSTOMERS ||--o{ ORDERS : places
    ORDERS ||--|{ ORDER_ITEMS : contains
    ORDERS ||--o{ KITCHEN_TICKETS : dispatches
    ORDERS ||--o| INVOICES : generates
    ORDERS ||--o{ PAYMENTS : collects
    ORDERS ||--o{ REFUNDS : reverses
    MENU_CATEGORIES ||--o{ MENU_ITEMS : groups
    MENU_ITEMS ||--o{ RECIPES : defines
    RECIPES ||--|{ RECIPE_INGREDIENTS : uses
    INGREDIENTS ||--o{ INVENTORY_STOCKS : tracked_in
    INGREDIENTS ||--o{ INVENTORY_MOVEMENTS : logged_in
    SUPPLIERS ||--o{ PURCHASE_ORDERS : fulfills
    PURCHASE_ORDERS ||--o{ GOODS_RECEIVED_NOTES : receives
```
