// 판매처 관리와 재고·출고에서 함께 불러오는 예시 판매처와 출고 내역
const sampleBuyers = [
    { id: "1", name: "동네 마트", note: "오전 10시 전 납품" },
    { id: "2", name: "할인 장터", note: "못난이 상품도 받음" }
];

const sampleShipments = [
    { harvestId: 1, buyerId: "1", grade: "regular", quantityKg: 15, shippedOn: "2026-11-25" },
    { harvestId: 1, buyerId: "2", grade: "imperfect", quantityKg: 6, shippedOn: "2026-11-25" }
];
