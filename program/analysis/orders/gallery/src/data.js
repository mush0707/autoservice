/* AS-005 (D-AS-4, D-AS-6) — the examples found on the internet (read 2026-12-11). The pictures are shown by their own
   addresses, nothing is copied. gpt: named by ChatGPT (the round asked on D-AS-6). rec: the planner's recommended (1–2).
   The captions are the source pages' own words about each picture; the pictures themselves were not opened here. */
window.AS_EXAMPLES = [
  {id: 1, name: 'Cin7 Core', kind: 'Աշխատող համակարգ · պահեստ և գնումներ', gpt: true, rec: 1,
    src: 'https://help.core.cin7.com/hc/en-us/articles/9034492644879-Process-a-Purchase',
    src2: 'https://help.core.cin7.com/hc/en-us/articles/9034480522511-Backorders-and-Split-Orders',
    pics: [
      {u: 'https://knowledgebasepublishing.blob.core.windows.net/core-help-center/Images/Purchase/Simple%20purchase/Processing%20a%20Purchase_22.jpg', c: 'Ինվոյսի բաժինը պատվերի ներսում՝ տողերը պատվերից կամ CSV ֆայլից'},
      {u: 'https://knowledgebasepublishing.blob.core.windows.net/core-help-center/Images/Purchase/Simple%20purchase/Processing%20a%20Purchase_23.jpg', c: 'Ապրանքի ընդունումը (Stock received) նույն պատվերում'},
      {u: 'https://knowledgebasepublishing.blob.core.windows.net/core-help-center/Images/Purchase/Reorder%20backordered/Backorders%20and%20Split%20Orders_4.jpg', c: 'Reorder backorders՝ պակասողներից նոր պատվեր'}
    ],
    good: 'Մեր հոսքին ամենամոտն է․ պատվերը, ինվոյսը և ընդունումը մեկ պատվերի ներսում են՝ առանձին բաժիններով, ինվոյսի տողերը բեռնվում են ֆայլից։ «Reorder backorders» էկրանը մեր ընդհանուր «Մնացած»-ն է՝ նշում ես տողերը և ստանում նոր պատվեր։',
    bad: 'Նրա պակասորդները ծնվում են վաճառքից, ոչ թե մատակարարի ինվոյսից․ էկրանները խիտ են՝ հաշվապահական դաշտերով (կանխավճար, հարկ, արժույթի փոխարժեք)։ Մաքսատան քայլ չունի։'},
  {id: 2, name: 'Zoho Inventory', kind: 'Աշխատող համակարգ · պահեստ և գնումներ', gpt: true, rec: 2,
    src: 'https://www.zoho.com/inventory/help/purchase-orders/purchase-receive.html',
    pics: [
      {u: 'https://www.zoho.com/inventory/help/images/purchase-orders/pr-1.png', c: 'Գնման պատվերի էջը՝ «Receive» կոճակով'},
      {u: 'https://www.zoho.com/inventory/help/images/purchase-orders/pr-2.png', c: 'Ընդունման էկրանը՝ քանակը ըստ տողի'}
    ],
    good: 'Կոմպակտ, բաց ադմին-տեսք՝ ամենամոտը Tabler-ին․ պատվերի էջում վերևում վիճակն ու հաջորդ գործողությունն են, ներքևում՝ կապված փաստաթղթերը։ Ընդունումը պարզ աղյուսակ է՝ պատվիրված և ստացված ըստ տողի։',
    bad: 'Վնասվածի առանձին սյունակ և մաքսատան քայլ չունի․ մասնակի ընդունումները մի քանի առանձին փաստաթուղթ են, իսկ մեզ մոտ մեկ պատվեր — մեկ ինվոյս։'},
  {id: 3, name: 'Odoo Purchase', kind: 'Աշխատող համակարգ · բաց կոդով ERP', gpt: true,
    src: 'https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/purchase/manage_deals/rfq.html',
    src2: 'https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/inventory/shipping_receiving/daily_operations/receipts_delivery_one_step.html',
    pics: [
      {u: 'https://www.odoo.com/documentation/18.0/_images/rfq-dashboard.png', c: 'Գնումների ցանկը'},
      {u: 'https://www.odoo.com/documentation/18.0/_images/receipts-delivery-one-step-new-rfq.png', c: 'Պատվերի ձևը՝ վերևում կարգավիճակների շարքով'},
      {u: 'https://www.odoo.com/documentation/18.0/_images/receipts-delivery-one-step-done-receipt.png', c: 'Ընդունված ապրանքագիրը՝ «Done» վիճակում'}
    ],
    good: 'Կարգավիճակների շարքը պատվերի գլխամասում մեր վեց քայլի ամենապարզ ցուցադրումն է։ Պատվերը, ընդունումը և հաշիվը առանձին փաստաթղթեր են՝ կապված կոճակներով, պատվերի տողում «Ստացված» սյունակ կա։',
    bad: 'Ծանր ERP է՝ շատ դաշտեր և մենյուներ․ պակասորդը նոր ընդունում է (backorder), ոչ թե գունավոր կոճակ ցանկում։ Մաքսատան քայլ և վնասվածի սյունակ ստանդարտում չկան։'},
  {id: 4, name: 'Flexport', kind: 'Բեռնափոխադրման և մաքսազերծման հարթակ', gpt: true,
    src: 'https://www.flexport.com/videos/shipment-details/', src2: 'https://www.flexport.com/products/visibility/',
    pics: [
      {u: 'https://cdn.sanity.io/images/ynj1yl20/development/1bab2957162734f28a7d3b723d4eb6a63300ed20-726x396.png', c: 'Բեռի էջի նոր տեսքը (տեսանյութի էջի նկարը)'},
      {u: 'https://cdn.sanity.io/images/ynj1yl20/development/4589a20c45cb62e98afad66d6e741a6121b856e9-2982x1678.png', c: 'Հարթակի էկրանը (Visibility էջից)'}
    ],
    good: 'Ճանապարհի և մաքսատան քայլերի լավագույն օրինակը․ ընթացիկ վիճակը պարզ բառերով, քայլերի պատմությունը իրական ամսաթվերով, խնդիրները առանձին։ Մեր «Pickup → Մաքսատանը → Ստացված»-ի համար։',
    bad: 'Բեռի էջ է, ոչ թե պահեստամասերի պատվեր․ տողեր, ինվոյսի համեմատում և «մնացած» չունի։ Շատ տվյալ (քարտեզ, նավ, կոնտեյներ), որ մեզ պետք չէ։'},
  {id: 5, name: 'Dynamics 365 · Invoice capture', kind: 'Microsoft-ի ERP · ինվոյսների ընդունում', gpt: true,
    src: 'https://learn.microsoft.com/en-us/dynamics365/finance/accounts-payable/invoice-capture-workspace',
    src2: 'https://learn.microsoft.com/en-us/dynamics365/guidance/techtalks/finance-invoice-capture-ga-features-functionality',
    pics: [
      {u: 'https://learn.microsoft.com/en-us/dynamics365/guidance/techtalks/media/finance-invoice-capture-process-invoice.svg', c: 'Ներկայացման սլայդ՝ ինվոյսի մշակման հոսքը (սլայդ է, ոչ էկրան)'},
      {u: 'https://learn.microsoft.com/en-us/dynamics365/guidance/techtalks/media/finance-invoice-capture-ap-invoice-automation.svg', c: 'Սլայդ՝ Capture → Process → Pay'}
    ],
    good: 'Ինվոյսը բեռնելուց հետո բնօրինակ փաստաթուղթը և կարդացված տողերը կողք կողքի են, զգուշացումներով, և ոչինչ չի գրանցվում մինչև հաստատումը։ Լավ գաղափար «Pickup»-ի համար՝ բեռնել → ստուգել → հաստատել։',
    bad: 'Նախատեսված է ցանկացած ձևի սկանավորված ինվոյսի համար (ճանաչում, դաշտերի համապատասխանեցում), իսկ մեր ինվոյսը ստանդարտ ֆայլ է։ Հանրային էկրանի նկար չգտնվեց՝ միայն սլայդներ։'},
  {id: 6, name: 'PartsTech', kind: 'Ավտոպահեստամասերի պատվերի հարթակ', gpt: true,
    src: 'https://partstech.com/',
    pics: [
      {u: 'https://partstech.com/images/2026-09-update/home-hero-banner-v2.webp', c: 'Կայքի առաջին նկարը'},
      {u: 'https://partstech.com/images/2026-09-update/home-step-4-place-order.webp', c: 'Պատվեր մի քանի մատակարարի՝ մեկ սեղմումով'}
    ],
    good: 'Ավտոսերվիսի լեզուն՝ մասի անունը և կոդը, բրենդը, մատակարարը, առկայությունը և առաքման վիճակը հենց ցանկում։ Լավ է պատվերի տողի տեսքի համար։',
    bad: 'Գնումը տեղական խանութներից է՝ նույն օրը առաքմամբ․ ինվոյսի ներմուծում, մաքսատուն և «մնացած» չկան։ Նկարները գովազդային են։'},
  {id: 7, name: 'inFlow Inventory', kind: 'Աշխատող համակարգ · պահեստ և գնումներ',
    src: 'https://www.inflowinventory.com/support/cloud/how-do-i-partially-receive-products-on-a-purchase-order-in-inflow-cloud',
    src2: 'https://www.inflowinventory.com/support/cloud/can-i-split-a-purchase-order-by-items-on-backorder-from-my-vendor',
    pics: [
      {u: 'https://www.inflowinventory.com/wp-content/uploads/2014/04/2_purchase-tab.png', c: 'Գնման պատվերը՝ տողի ընդունման նշանով'},
      {u: 'https://www.inflowinventory.com/wp-content/uploads/2024/02/1-1.png', c: 'Պատվերի բաժանումը ըստ ստացվածի (Split by received)'}
    ],
    good: 'Տողի վիճակը փոքր նշանով է՝ դատարկ, կիսով լցված կամ լրիվ շրջան․ դա մեր «լրացված է / լրացված չէ»-ի պարզ ցուցադրումն է։ «Split by received»-ը ստացվածն ու պակասողը բաժանում է՝ մեր «մնացածից նոր պատվեր»-ի նման։',
    bad: 'Նկարները մասամբ հին են (2014), տեսքը խիտ է․ ինվոյսի ներմուծում, մաքսատուն և վնասվածի սյունակ չկան։'},
  {id: 8, name: 'Katana', kind: 'Աշխատող համակարգ · արտադրություն և գնումներ',
    src: 'https://katanamrp.com/features/purchasing/',
    pics: [
      {u: 'https://katanamrp.com/wp-content/uploads/2026/11/2026-WEB-Product-Purchasing-4-Supplier_orders-product-UI.webp', c: 'Բաց պատվերները՝ սպասվող ժամանման ամսաթվով և վիճակով'},
      {u: 'https://katanamrp.com/wp-content/uploads/2026/11/2026-WEB-Product-Purchasing-2-Scan_to_receive-product-UI.webp', c: 'Ընդունում սկանավորելով'}
    ],
    good: 'Բաց պատվերների ցանկը մաքուր է՝ մատակարարը, սպասվող ժամանումը և առաքման վիճակը մեկ տողում․ ընդունումը հարմար է պլանշետում և հեռախոսում։',
    bad: 'Կայքի նկարները մարքեթինգային են՝ նկարված, ոչ իրական էկրան․ արտադրության համակարգ է, ինվոյսի համեմատում և մաքսատուն չունի։'},
  {id: 9, name: 'Shopmonkey · Purchase orders', kind: 'Ավտոսերվիսի կառավարման համակարգ',
    src: 'https://help.shopmonkey.io/en/articles/3872299-purchase-orders',
    pics: [
      {u: 'https://support.shopmonkey.io/hc/article_attachments/38741692470036', c: 'Նոր գնման պատվերի ձևը'},
      {u: 'https://support.shopmonkey.io/hc/article_attachments/38741692686100', c: 'Պատվերի կարգավիճակի բաժինը'},
      {u: 'https://support.shopmonkey.io/hc/article_attachments/38741724262292', c: '«Ordered»-ից հետո՝ ստացված քանակը ըստ տողի'}
    ],
    good: 'Ավտոսերվիսի գնման պատվեր է՝ պարզ ձև, կարգավիճակի առանձին բաժին, մատակարարի ինվոյսի համարի դաշտ, իսկ «Ordered»-ից հետո՝ ստացված քանակ ըստ տողի։',
    bad: 'Կարգավիճակը փոխվում է ազատ ընտրությամբ (ChatGPT-ն դա սխալ է համարում)․ մաքսատան քայլ, ինվոյսի ներմուծում և «մնացած»-ի ընդհանուր ցանկ չկան։'},
  {id: 10, name: 'Tekmetric · Parts orders', kind: 'Ավտոսերվիսի կառավարման համակարգ',
    src: 'https://support.tekmetric.com/hc/en-us/articles/1500012315162-How-to-Manage-Your-Purchase-Orders',
    src2: 'https://support.tekmetric.com/hc/en-us/articles/360053611714-Parts-Reconciliation',
    pics: [
      {u: 'https://support.tekmetric.com/hc/article_attachments/1500001681662', c: 'Ստացված մասերի տեսքը (Parts Purchased)'},
      {u: 'https://support.tekmetric.com/hc/article_attachments/360102743153', c: 'Բոլոր մասերի ֆիլտրը'}
    ],
    good: 'Պատվերների որոնում ըստ պատվերի, մատակարարի, PO-ի և մասի համարի, ֆիլտր ըստ վիճակի (պատվիրված / ստացված / մասամբ ստացված)՝ մեր որոնման պահանջն է։ Մասերը համադրվում են մատակարարի ինվոյսի հետ։',
    bad: 'Պատվերները հիմնականում կապված են մեքենայի նորոգման հետ, ոչ թե պահեստի․ մաքսատուն և ինվոյսի ֆայլ չկան, իսկ էկրանների մեծ մասը միայն օգնության էջերում է։'},
  {id: 11, name: 'ERPNext · Purchase Receipt', kind: 'Բաց կոդով ERP',
    src: 'https://docs.frappe.io/erpnext/user/manual/en/purchase-receipt',
    pics: [
      {u: 'https://docs.frappe.io/files/docs-20261022-docs-buying-purchase-receipt-quantities.png', c: 'Ընդունման տողերը՝ 195 ընդունված, 5 մերժված'},
      {u: 'https://docs.frappe.io/files/docs-20261022-docs-buying-purchase-receipt-order-result.png', c: 'Պատվերը ընդունումից հետո՝ ստացվածի տոկոսով'}
    ],
    good: 'Ընդունման տողում «ընդունված» և «մերժված» քանակները առանձին են, մերժվածը գնում է առանձին պահեստ՝ ճիշտ D-AS-6-ի «վնասվածը առանձին»-ն է։ Պատվերի վրա երևում է ստացվածի տոկոսը։',
    bad: 'Լիարժեք ERP՝ շատ դաշտերով (հարկ, հաշիվներ, խմբաքանակ)․ կարգավիճակները ճանապարհի և մաքսատան քայլեր չունեն։'},
  {id: 12, name: 'Fishbowl', kind: 'Աշխատող համակարգ · պահեստ և գնումներ',
    src: 'https://www.fishbowlinventory.com/features/receive-goods',
    pics: [
      {u: 'https://fishbowlinventory.com/cdn-cgi/imagedelivery/ATvc_uZ95N6rvOZsgbjNxw/purchase-orders-fishbowl-screen.svg/public', c: 'Գնման պատվերների էկրանի նկարազարդում'}
    ],
    good: 'Ընդունումը առանձին բաժին է՝ բաց պատվերների ցանկից ընտրում ես և ընդունում, պատվիրվածի և ստացվածի տարբերությունը համադրվում է (reconcile)։',
    bad: 'Հին համակարգչային ծրագիր է, կայքում միայն նկարազարդում կա, ոչ իրական էկրան․ մաքսատուն և ինվոյսի ներմուծում չկան։'}
];
