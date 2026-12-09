# SPEC - Shipping Fee - Project tmdt-b2c

## 1. Goal
Auto calculate shipping fee for tech shop, by region + shipping type + weight.

## 2. Rules - FINAL
1. Customer selects Province -> Determine Region: South / Central / North
2. Customer selects Type: Standard / Fast
3. Check FREESHIP first, free including bulky fee:
   - Order >= 5,000,000 -> Shipping = 0, nationwide
   - Order >= 2,000,000 + Province = Can Tho -> Shipping = 0
4. If not freeship:
   - Price table: South 20k / 40k, Central 35k / 60k, North 40k / 70k
     (Standard / Fast)
   - Bulky fee by total order weight:
     < 3kg: + 0
     3kg - 10kg: + 30,000
     > 10kg: + 60,000
   - Total Shipping = Price by region + Bulky fee

## 3. Data
- Table shipping_rates: region, type, price
- Table products: add column weight (kg), is_bulky
- Table orders: add column shipping_fee, shipping_type, province

## 4. Language Rule - IMPORTANT
- Code, variable names, function names, comments: English
- User-facing strings on website: Vietnamese, use lang/vi files
  Example: shipping_fee = 0 -> Display "Miễn phí vận chuyển"
  Example: shipping_fee = 50000 -> Display "Phí vận chuyển: 50.000đ"

## 5. Out of scope
- No real GHN / Viettel Post API integration
- No separate freeship voucher code
- No per-product shipping, only total order

## 6. Must pass tests
- Order 6tr in Hanoi, Fast, 8kg -> Shipping = 0
- Order 2.5tr in Can Tho, Fast, 5kg -> Shipping = 0
- Order 1tr in Hanoi, Standard, 1kg -> Shipping = 40k
- Order 1tr in Can Tho, Standard, 8kg -> Shipping = 20k + 30k = 50k
- Order 1tr in Da Nang, Fast, 12kg -> Shipping = 60k + 60k = 120k
