# ERD — Toples Lokal

> Diagram ini dibuat menggunakan sintaks **Mermaid ER Diagram**.
> Render dengan [Mermaid Live Editor](https://mermaid.live) atau ekstensi VS Code.

```mermaid
erDiagram

    users {
        bigint      id              PK
        string      name
        string      phone           "nullable"
        string      email           UK
        timestamp   email_verified_at "nullable"
        string      password
        string      role            "customer | admin"
        text        address         "nullable"
        string      remember_token  "nullable"
        timestamp   created_at
        timestamp   updated_at
    }

    categories {
        bigint      id              PK
        string      name
        text        description     "nullable"
        boolean     is_active       "default true"
        timestamp   created_at
        timestamp   updated_at
    }

    products {
        bigint      id              PK
        bigint      category_id     FK
        string      name
        string      slug            UK
        text        description
        integer     price           "Rupiah"
        string      image           "nullable, TBD"
        string      sales_type      "stock | preorder"
        integer     stock           "nullable (preorder=null)"
        string      preorder_duration "nullable, TBD batas maks"
        boolean     is_best_seller  "default false"
        boolean     is_recommended  "default false"
        boolean     is_active       "default true"
        timestamp   created_at
        timestamp   updated_at
    }

    carts {
        bigint      id              PK
        bigint      user_id         FK-UK "1 cart/user"
        timestamp   created_at
        timestamp   updated_at
    }

    cart_items {
        bigint      id              PK
        bigint      cart_id         FK
        bigint      product_id      FK
        integer     quantity        "gt 0"
        integer     price           "Rupiah sementara"
        timestamp   created_at
        timestamp   updated_at
    }

    shipping_zones {
        bigint      id              PK
        string      name
        decimal     min_distance    "km"
        decimal     max_distance    "km"
        integer     shipping_cost   "Rupiah"
        boolean     is_active       "default true"
        timestamp   created_at
        timestamp   updated_at
    }

    orders {
        bigint      id              PK
        bigint      user_id         FK
        string      order_number    UK
        integer     subtotal        "Rupiah"
        string      delivery_method "delivery | pickup"
        bigint      shipping_zone_id FK-nullable
        decimal     distance        "km, nullable"
        integer     shipping_cost   "Rupiah, 0=pickup"
        string      recipient_name
        string      recipient_phone
        text        delivery_address "nullable"
        string      payment_method  "transfer | cod"
        datetime    payment_deadline "nullable, transfer+24jam"
        string      status          "default pending_payment"
        text        cancellation_reason "nullable"
        text        admin_note      "nullable"
        text        notes           "nullable"
        datetime    confirmed_at    "nullable"
        datetime    completed_at    "nullable"
        datetime    cancelled_at    "nullable"
        timestamp   created_at
        timestamp   updated_at
    }

    order_items {
        bigint      id              PK
        bigint      order_id        FK
        bigint      product_id      FK
        string      product_name    "snapshot"
        integer     price           "snapshot Rupiah"
        integer     quantity
        integer     subtotal        "price x qty"
        timestamp   created_at
        timestamp   updated_at
    }

    payments {
        bigint      id              PK
        bigint      order_id        FK-UK "1 payment/order"
        string      payment_method  "transfer | cod"
        integer     amount          "Rupiah"
        string      proof_file      "nullable"
        string      proof_original_name "nullable"
        string      proof_mime_type "nullable"
        bigint      proof_size      "nullable bytes"
        string      status
        text        rejection_reason "nullable"
        datetime    paid_at         "nullable"
        datetime    verified_at     "nullable"
        bigint      verified_by     FK-nullable
        timestamp   created_at
        timestamp   updated_at
    }

    order_status_histories {
        bigint      id              PK
        bigint      order_id        FK

---

## Nilai Status

### `orders.status`

| Nilai | Keterangan |
|-------|------------|
| `pending_payment` | Pesanan baru, menunggu pembayaran (transfer) atau konfirmasi admin (COD) |
| `payment_review` | Bukti transfer diupload, menunggu verifikasi admin |
| `payment_verified` | Pembayaran transfer diverifikasi admin |
| `confirmed` | Pesanan dikonfirmasi admin (terutama COD) |
| `processing` | Pesanan sedang diproses/dibuat |
| `ready_for_pickup` | Siap diambil (pickup) |
| `ready_for_delivery` | Siap diantar (delivery) |
| `completed` | Pesanan selesai |
| `cancellation_requested` | Pembeli mengajukan pembatalan |
| `cancelled` | Pesanan dibatalkan |
| `payment_rejected` | Bukti transfer ditolak admin |
| `expired` | Transfer tidak dibayar dalam 24 jam |

### `payments.status`

| Nilai | Keterangan |
|-------|------------|
| `pending` | Menunggu pembeli bayar/upload bukti |
| `waiting_verification` | Bukti diupload, menunggu admin |
| `verified` | Pembayaran terverifikasi |
| `rejected` | Bukti ditolak admin |
| `expired` | Batas waktu terlewat |
| `cod_pending` | COD belum diterima |
| `cod_received` | COD sudah diterima |

---

## Aturan FK (On Delete)

| Tabel | Kolom FK | On Delete |
|-------|----------|-----------|
| `products` | `category_id` | RESTRICT |
| `carts` | `user_id` | CASCADE |
| `cart_items` | `cart_id` | CASCADE |
| `cart_items` | `product_id` | RESTRICT |
| `orders` | `user_id` | RESTRICT |
| `orders` | `shipping_zone_id` | RESTRICT |
| `order_items` | `order_id` | CASCADE |
| `order_items` | `product_id` | RESTRICT |
| `payments` | `order_id` | CASCADE |
| `payments` | `verified_by` | RESTRICT |
| `order_status_histories` | `order_id` | CASCADE |
| `order_status_histories` | `changed_by` | RESTRICT |

---

## Item TBD (Belum Ditentukan)

- Nama dan harga produk asli
- Foto produk (`products.image`)
- Nomor WhatsApp usaha
- Alamat usaha dan detail lokasi pickup
- Rekening bank untuk transfer
- Logo dan slogan website
- Batas maksimal preorder (`preorder_duration`)
- Aturan pembatalan setelah pembayaran berhasil
- Format laporan (PDF/Excel)
- Apakah pesanan boleh diubah setelah dibuat
- Apakah satu pesanan boleh campuran produk stok + preorder
- Apakah admin boleh mengubah ongkir manual

        string      status
        text        note            "nullable"
        bigint      changed_by      FK-nullable
        timestamp   created_at
        timestamp   updated_at
    }

    users           ||--o| carts                   : "hasOne"
    users           ||--o{ orders                  : "hasMany"
    users           ||--o{ payments                : "verifies"
    users           ||--o{ order_status_histories  : "changes"
    categories      ||--o{ products                : "hasMany"
    products        ||--o{ cart_items              : "hasMany"
    products        ||--o{ order_items             : "hasMany"
    carts           ||--o{ cart_items              : "hasMany"
    shipping_zones  ||--o{ orders                  : "hasMany"
    orders          ||--o{ order_items             : "hasMany"
    orders          ||--o| payments                : "hasOne"
    orders          ||--o{ order_status_histories  : "hasMany"
```
