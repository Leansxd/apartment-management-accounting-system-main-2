<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Denetim kaydındaki kodların (işlem, modül, referans, alan adı) ekranda gösterilen Türkçe karşılıkları.
 * Kayıtlar kod olarak saklanmaya devam eder; yalnızca gösterim çevrilir. Karşılığı tanımlı olmayan kod
 * okunabilir hale getirilerek gösterilir (alt çizgi yerine boşluk).
 */
final class AuditLabels
{
    /** @var array<string, string> */
    public const MODULES = [
        'AUTH' => 'Oturum',
        'COMMUNICATION' => 'İletişim',
        'DEBT' => 'Borç & Aidat',
        'EXPENSE' => 'Gider',
        'FINANCE' => 'Finans',
        'MEMBERS' => 'Sakinler',
        'OPERATIONS' => 'Operasyon',
        'PORTFOLIO' => 'Emlak Portföyü',
        'SETTINGS' => 'Site Ayarları',
        'STRUCTURE' => 'Blok & Daire',
        'SYSTEM' => 'Sistem',
        'UNITS' => 'Daireler',
        'USERS' => 'Kullanıcılar',
    ];

    /** @var array<string, string> */
    public const ACTIONS = [
        'ADD_MANAGER' => 'Yönetici eklendi',
        'ADJUST_STOCK' => 'Stok girişi / çıkışı',
        'APPLY_ADVANCE' => 'Avans mahsup edildi',
        'APPROVE_EXPENSE' => 'Gider ödendi',
        'AUTHORIZE_EXPENSE' => 'Gider onaylandı',
        'AUTO_REMINDERS' => 'Otomatik hatırlatma gönderildi',
        'CANCEL_METER_BILL' => 'Sayaç faturası iptal edildi',
        'CANCEL_PAYMENT_PROMISE' => 'Ödeme sözü iptal edildi',
        'CLOSE_PERIOD' => 'Dönem kapatıldı',
        'COLLECTION' => 'Tahsilat alındı',
        'CREATE_BACKUP' => 'Yedek alındı',
        'DELETE_DEBT' => 'Borç silindi',
        'DISTRIBUTE_DEBT' => 'Borç dağıtıldı',
        'DUES_INCREASE' => 'Aidat artırıldı',
        'FX_DIFFERENCE' => 'Kur farkı kaydedildi',
        'GENERAL_EXPENSE' => 'Genel gider kaydedildi',
        'GENERAL_INCOME' => 'Genel gelir kaydedildi',
        'GENERATE_DUES' => 'Aidat tahakkuku yapıldı',
        'IMPORT_UNITS' => 'Daireler içe aktarıldı',
        'INSTALLMENTS' => 'Borç taksitlendirildi',
        'LATE_FEES' => 'Gecikme zammı işlendi',
        'LEGAL_OFF' => 'İcra takibi kaldırıldı',
        'LEGAL_ON' => 'İcra takibine alındı',
        'LOGIN' => 'Giriş yapıldı',
        'LOGIN_FAILED' => 'Hatalı giriş denemesi',
        'LOGOUT' => 'Çıkış yapıldı',
        'MANUAL_JOURNAL' => 'Elle yevmiye kaydı',
        'METER_BILL' => 'Sayaç faturası dağıtıldı',
        'OPENING_BALANCE' => 'Açılış bakiyesi girildi',
        'PASSWORD_RESET' => 'Şifre sıfırlandı',
        'PAY_EXPENSE' => 'Gider ödemesi yapıldı',
        'PAYMENT_PROMISE' => 'Ödeme sözü alındı',
        'PAYROLL' => 'Bordro işlendi',
        'PURGE_MEMBER' => 'Sakin kalıcı olarak silindi',
        'RECHARGE_EXPENSE' => 'Gider daireye yansıtıldı',
        'RECURRING_EXPENSES' => 'Tekrarlayan giderler işlendi',
        'REFUND_ADVANCE' => 'Avans iade edildi',
        'REMOVE_MANAGER' => 'Yönetici çıkarıldı',
        'REOPEN_PERIOD' => 'Kapalı dönem açıldı',
        'RESET_APARTMENT' => 'Site verileri sıfırlandı',
        'RESTORE_BACKUP' => 'Yedek geri yüklendi',
        'RESTORE_MEMBER' => 'Sakin geri alındı',
        'REVERSE_MANUAL_JOURNAL' => 'Elle yevmiye kaydı iptal edildi',
        'REVERSE_TRANSACTION' => 'Kasa hareketi iptal edildi',
        'SEND_NOTIFICATION' => 'Bildirim gönderildi',
        'SEND_REMINDERS' => 'Borç hatırlatması gönderildi',
        'TRANSFER' => 'Virman yapıldı',
        'TWO_FACTOR_FAILED' => 'Hatalı doğrulama kodu',
        'UPDATE_DEBT' => 'Borç güncellendi',
        'UPDATE_MANAGER_ROLE' => 'Yönetici rolü değiştirildi',
        'UPDATE_ROLE_PERMISSIONS' => 'Rol izinleri değiştirildi',
        'UPDATE_UNIT_GROUP_MEMBERS' => 'Daire grubu üyeleri değiştirildi',
        'YEAR_END_CLOSE' => 'Yıl kapanışı yapıldı',
    ];

    /** @var array<string, string> CREATE_/UPDATE_/DELETE_ ile biten kayıt işlemleri ve referanslar için kayıt türü */
    public const ENTITIES = [
        'announcement' => 'Duyuru',
        'apartment' => 'Site',
        'asset' => 'Demirbaş',
        'budget_item' => 'Bütçe kalemi',
        'cash_tx' => 'Kasa hareketi',
        'cashbox' => 'Kasa',
        'common_area' => 'Ortak alan',
        'debt' => 'Borç',
        'decision' => 'Karar',
        'document' => 'Belge',
        'dues' => 'Aidat tahakkuku',
        'dues_definition' => 'Aidat tanımı',
        'expense' => 'Gider',
        'inst' => 'Taksit',
        'inventory_item' => 'Stok kalemi',
        'late' => 'Gecikme zammı',
        'meeting' => 'Toplantı',
        'member' => 'Sakin',
        'meter' => 'Sayaç',
        'meter_bill' => 'Sayaç faturası',
        'meter_reading' => 'Sayaç okuması',
        'meterbill' => 'Sayaç faturası',
        'poll' => 'Anket',
        'promise' => 'Ödeme sözü',
        'property' => 'İlan',
        'recharge' => 'Masraf yansıtma',
        'reservation' => 'Rezervasyon',
        'security_entry' => 'Güvenlik kaydı',
        'staff' => 'Personel',
        'task' => 'Görev',
        'ticket' => 'Talep',
        'ticket_message' => 'Talep mesajı',
        'transaction_category' => 'Kategori',
        'unit' => 'Daire',
        'unit_group' => 'Daire grubu',
        'user' => 'Kullanıcı',
        'vendor' => 'Firma',
        'year' => 'Yıl',
    ];

    /** @var array<string, string> */
    private const VERBS = ['CREATE' => 'eklendi', 'UPDATE' => 'güncellendi', 'DELETE' => 'silindi'];

    /** @var array<string, string> Detay sütunundaki alan adları */
    public const FIELDS = [
        'activated_at' => 'Hesap bağlanma',
        'address' => 'Adres',
        'advance' => 'Avansa giden',
        'allow_negative_cashbox' => 'Eksi kasaya izin',
        'amount' => 'Tutar',
        'apartment_id' => 'Site',
        'applied' => 'Borca uygulanan',
        'archived' => 'Arşivlenen',
        'attached' => 'Eklenen',
        'block_id' => 'Blok',
        'cashbox' => 'Kasa',
        'category' => 'Kategori',
        'category_id' => 'Kategori',
        'category_name' => 'Kategori',
        'changes' => 'Değişiklikler',
        'channel' => 'Kanal',
        'city' => 'Şehir',
        'closed_until' => 'Kapanış tarihi',
        'code' => 'Kod',
        'content' => 'İçerik',
        'cost' => 'Maliyet',
        'count' => 'Adet',
        'created' => 'Oluşturulan',
        'currency' => 'Para birimi',
        'date' => 'Tarih',
        'debt' => 'Borç',
        'decided_on' => 'Karar tarihi',
        'decision_no' => 'Karar no',
        'delta' => 'Miktar değişimi',
        'description' => 'Açıklama',
        'detached' => 'Çıkarılan',
        'device' => 'Cihaz',
        'due_date' => 'Vade',
        'email' => 'E-posta',
        'emails_queued' => 'Kuyruğa alınan e-posta',
        'exchange_rate' => 'Kur',
        'expense_approval_limit' => 'Gider onay sınırı',
        'expires_on' => 'Geçerlilik sonu',
        'failed' => 'Başarısız',
        'file_path' => 'Dosya yolu',
        'from' => 'Kaynak',
        'full_name' => 'Ad soyad',
        'gross_area' => 'Brüt alan',
        'id' => 'Kayıt no',
        'invoice_date' => 'Fatura tarihi',
        'invoice_no' => 'Fatura no',
        'is_active' => 'Aktif',
        'land_share' => 'Arsa payı',
        'location' => 'Konum',
        'method' => 'Ödeme şekli',
        'mime' => 'Dosya türü',
        'min_stock' => 'Asgari stok',
        'mode' => 'Yöntem',
        'name' => 'Ad',
        'net_area' => 'Net alan',
        'new' => 'Yeni',
        'note' => 'Not',
        'old' => 'Eski',
        'original_amount' => 'Döviz tutarı',
        'original_name' => 'Dosya adı',
        'paid_amount' => 'Ödenen',
        'paid_total' => 'Ödenen toplam',
        'payer' => 'Ödeyen',
        'payment_group' => 'Ödeme grubu',
        'performed_by' => 'İşlemi yapan',
        'period' => 'Dönem',
        'phone' => 'Telefon',
        'priority' => 'Öncelik',
        'promised_on' => 'Söz tarihi',
        'quantity' => 'Miktar',
        'rate' => 'Oran',
        'reason' => 'Gerekçe',
        'received' => 'Alınan',
        'received_currency' => 'Alınan para birimi',
        'remaining' => 'Kalan',
        'remaining_amount' => 'Kalan',
        'responsible' => 'Sorumlu',
        'role' => 'Rol',
        'safety_backup' => 'Güvenlik yedeği',
        'sent' => 'Gönderilen',
        'sent_currency' => 'Gönderilen para birimi',
        'size' => 'Boyut',
        'skipped' => 'Atlanan',
        'skipped_no_area' => 'Alanı olmadığı için atlanan',
        'status' => 'Durum',
        'subject' => 'Konu',
        'target' => 'Hedef',
        'tax_number' => 'Vergi no',
        'title' => 'Başlık',
        'to' => 'Hedef',
        'total' => 'Toplam',
        'total_amount' => 'Toplam tutar',
        'type' => 'Tür',
        'unit' => 'Daire',
        'unit_id' => 'Daire',
        'unit_no' => 'Daire no',
        'units' => 'Daireler',
        'uploaded_by' => 'Yükleyen',
        'usage_type' => 'Kullanım türü',
        'user_id' => 'Kullanıcı',
        'value' => 'Değer',
        'vat_rate' => 'KDV oranı',
        'vendor_id' => 'Firma',
        'waived' => 'Silinen (affedilen)',
    ];

    public static function module(?string $code): string
    {
        return $code === null ? '—' : (self::MODULES[$code] ?? self::readable($code));
    }

    /** İşlem kodu; CREATE_UNIT gibi kayıt işlemleri "Daire eklendi" olarak gösterilir. */
    public static function action(string $code): string
    {
        if (isset(self::ACTIONS[$code])) {
            return self::ACTIONS[$code];
        }
        [$prefix, $entity] = array_pad(explode('_', $code, 2), 2, '');
        if (isset(self::VERBS[$prefix]) && isset(self::ENTITIES[mb_strtolower($entity)])) {
            return self::ENTITIES[mb_strtolower($entity)].' '.self::VERBS[$prefix];
        }

        return self::readable($code);
    }

    /** "debt:12" → "Borç #12"; tanınmayan referans olduğu gibi kalır. */
    public static function reference(?string $reference): string
    {
        if ($reference === null || $reference === '') {
            return '—';
        }
        [$entity, $id] = array_pad(explode(':', $reference, 2), 2, null);

        return isset(self::ENTITIES[$entity]) && $id !== null ? self::ENTITIES[$entity].' #'.$id : $reference;
    }

    public static function field(string $field): string
    {
        return self::FIELDS[$field] ?? self::readable($field);
    }

    /**
     * Arama metnine Türkçe adı uyan işlem kodları (ör. "tahsilat" → COLLECTION).
     *
     * @return list<string>
     */
    public static function actionsMatching(string $term): array
    {
        $term = mb_strtolower(trim($term));
        if ($term === '') {
            return [];
        }

        return array_keys(array_filter(self::ACTIONS, fn (string $label) => str_contains(mb_strtolower($label), $term)));
    }

    private static function readable(string $code): string
    {
        return Str::ucfirst(mb_strtolower(str_replace('_', ' ', $code)));
    }
}
