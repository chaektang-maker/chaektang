export const THAI_MONTHS = [
    'มกราคม',
    'กุมภาพันธ์',
    'มีนาคม',
    'เมษายน',
    'พฤษภาคม',
    'มิถุนายน',
    'กรกฎาคม',
    'สิงหาคม',
    'กันยายน',
    'ตุลาคม',
    'พฤศจิกายน',
    'ธันวาคม',
];

export const THAI_MONTHS_SHORT = [
    'ม.ค.',
    'ก.พ.',
    'มี.ค.',
    'เม.ย.',
    'พ.ค.',
    'มิ.ย.',
    'ก.ค.',
    'ส.ค.',
    'ก.ย.',
    'ต.ค.',
    'พ.ย.',
    'ธ.ค.',
];

/**
 * แปลงวันที่ YYYY-MM-DD (หรือ ISO string) เป็นรูปแบบไทย เช่น "16 ธันวาคม 2569"
 * ปลอดภัยจากปัญหา UTC Timezone ลดลง 1 วัน
 */
export function formatThaiDate(dateInput, shortMonth = false) {
    if (!dateInput) return '';
    const str = String(dateInput).trim();
    const match = str.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!match) return str;

    const yearAD = parseInt(match[1], 10);
    const monthIdx = parseInt(match[2], 10) - 1;
    const day = parseInt(match[3], 10);

    if (monthIdx < 0 || monthIdx > 11 || day < 1 || day > 31) {
        return str;
    }

    const monthName = shortMonth ? THAI_MONTHS_SHORT[monthIdx] : THAI_MONTHS[monthIdx];
    return `${day} ${monthName} ${yearAD + 543}`;
}
