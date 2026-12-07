<?php

namespace App\Support;

use App\Models\StoreSetting;
use Illuminate\Support\Facades\Facade;

/**
 * Centralized Bangladesh market reference data, shipping rules, and BDT formatting.
 */
class BangladeshData
{
    public const CURRENCY_SYMBOL = '৳';

    public const DELIVERY_ZONES = [
        'inside_dhaka' => [
            'label' => 'Inside Dhaka Metro',
            'eta' => '24–48 Hours',
            'fee' => 60,
            'free_over' => 3000,
        ],
        'sub_dhaka' => [
            'label' => 'Dhaka Sub-urban (Savar, Gazipur, Narayanganj, Keraniganj)',
            'eta' => '2–3 Days',
            'fee' => 90,
            'free_over' => 4000,
        ],
        'outside_dhaka' => [
            'label' => 'Outside Dhaka (All 64 Districts)',
            'eta' => '3–5 Days',
            'fee' => 120,
            'free_over' => 5000,
        ],
    ];

    public const PAYMENT_METHODS = [
        'cod' => [
            'label' => 'Cash on Delivery (COD)',
            'subtitle' => 'Pay cash when parcel arrives at your doorstep',
            'requires_trx' => false,
        ],
        'bkash' => [
            'label' => 'bKash Payment',
            'subtitle' => 'Merchant: 01711-000888 (Send Money / Payment)',
            'requires_trx' => true,
        ],
        'nagad' => [
            'label' => 'Nagad Payment',
            'subtitle' => 'Merchant: 01811-000999 (Send Money / Payment)',
            'requires_trx' => true,
        ],
        'rocket' => [
            'label' => 'Rocket (DBBL)',
            'subtitle' => 'Merchant: 01611-000777 (DBBL Mobile Banking)',
            'requires_trx' => true,
        ],
        'upay' => [
            'label' => 'Upay Payment',
            'subtitle' => 'Merchant: 01911-000666 (Upay Wallet)',
            'requires_trx' => true,
        ],
        'card' => [
            'label' => 'Card / SSLCommerz Gateway',
            'subtitle' => 'Visa, Mastercard, DBBL Nexus via SSLCommerz',
            'requires_trx' => false,
        ],
    ];

    /**
     * Payment methods merged with live configured merchant numbers from StoreSetting.
     *
     * @return array<string, array{label: string, subtitle: string, requires_trx: bool}>
     */
    public static function paymentMethods(): array
    {
        $methods = self::PAYMENT_METHODS;
        if (Facade::getFacadeApplication() !== null) {
            $bk = StoreSetting::getValue('bkash_merchant', '01711-000888');
            $ng = StoreSetting::getValue('nagad_merchant', '01811-000999');
            $rk = StoreSetting::getValue('rocket_merchant', '01611-000777');
            $up = StoreSetting::getValue('upay_merchant', '01911-000666');

            if ($bk !== '') {
                $methods['bkash']['subtitle'] = StoreSetting::bool('bkash_api_enabled')
                    ? 'Direct bKash Tokenized Checkout Redirect'
                    : "Merchant: {$bk} (Send Money / Payment)";
            }
            if ($ng !== '') {
                $methods['nagad']['subtitle'] = "Merchant: {$ng} (Send Money / Payment)";
            }
            if ($rk !== '') {
                $methods['rocket']['subtitle'] = "Merchant: {$rk} (DBBL Mobile Banking)";
            }
            if ($up !== '') {
                $methods['upay']['subtitle'] = "Merchant: {$up} (Upay Wallet)";
            }
        }

        return $methods;
    }

    public const ORDER_STATUSES = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    public const COURIERS = [
        'Steadfast' => [
            'label' => 'Steadfast Courier',
            'track_url' => 'https://steadfast.com.bd/t/{code}',
        ],
        'Pathao' => [
            'label' => 'Pathao Courier',
            'track_url' => 'https://merchant.pathao.com/tracking?consignment_id={code}',
        ],
        'RedX' => [
            'label' => 'RedX Delivery',
            'track_url' => 'https://redx.com.bd/track-global-parcel/?trackingId={code}',
        ],
        'CarryBee' => [
            'label' => 'CarryBee Express',
            'track_url' => 'https://carrybee.com/track/{code}',
        ],
        'Paperfly' => [
            'label' => 'Paperfly',
            'track_url' => 'https://go.paperfly.com.bd/track/{code}',
        ],
        'Sundarban' => [
            'label' => 'Sundarban Courier',
            'track_url' => null,
        ],
        'SA Paribahan' => [
            'label' => 'SA Paribahan',
            'track_url' => null,
        ],
    ];

    public const COURIER_STATUSES = [
        'pending' => 'Pending Pickup',
        'in_transit' => 'In Transit',
        'out_for_delivery' => 'Out for Delivery',
        'delivered' => 'Delivered',
        'failed' => 'Failed Attempt',
        'rescheduled' => 'Rescheduled',
        'returned' => 'Returned',
    ];

    /**
     * All 8 divisions and 64 districts of Bangladesh.
     *
     * @return array<string, list<string>>
     */
    public static function divisions(): array
    {
        return [
            'Dhaka' => [
                'Dhaka', 'Faridpur', 'Gazipur', 'Gopalganj', 'Kishoreganj', 'Madaripur',
                'Manikganj', 'Munshiganj', 'Narayanganj', 'Narsingdi', 'Rajbari', 'Shariatpur', 'Tangail',
            ],
            'Chattogram' => [
                'Bandarban', 'Brahmanbaria', 'Chandpur', 'Chattogram', 'Cumilla', "Cox's Bazar",
                'Feni', 'Khagrachhari', 'Lakshmipur', 'Noakhali', 'Rangamati',
            ],
            'Rajshahi' => [
                'Bogura', 'Chapainawabganj', 'Joypurhat', 'Naogaon', 'Natore', 'Pabna', 'Rajshahi', 'Sirajganj',
            ],
            'Khulna' => [
                'Bagerhat', 'Chuadanga', 'Jashore', 'Jhenaidah', 'Khulna', 'Kushtia',
                'Magura', 'Meherpur', 'Narail', 'Satkhira',
            ],
            'Barishal' => [
                'Barguna', 'Barishal', 'Bhola', 'Jhalokati', 'Patuakhali', 'Pirojpur',
            ],
            'Sylhet' => [
                'Habiganj', 'Moulvibazar', 'Sunamganj', 'Sylhet',
            ],
            'Rangpur' => [
                'Dinajpur', 'Gaibandha', 'Kurigram', 'Lalmonirhat', 'Nilphamari', 'Panchagarh', 'Rangpur', 'Thakurgaon',
            ],
            'Mymensingh' => [
                'Jamalpur', 'Mymensingh', 'Netrokona', 'Sherpur',
            ],
        ];
    }

    /**
     * Format a numeric amount in Bangladeshi Taka (BDT).
     */
    public static function formatBdt(float|int|string|null $amount): string
    {
        $symbol = self::CURRENCY_SYMBOL;
        if (Facade::getFacadeApplication() !== null) {
            $configured = StoreSetting::getValue('currency_symbol', self::CURRENCY_SYMBOL);
            if ($configured !== '') {
                $symbol = $configured;
            }
        }

        return $symbol.' '.number_format((float) $amount, 0, '.', ',');
    }

    /**
     * Delivery zone rules merged with admin-configured rates from StoreSetting when available.
     *
     * @return array<string, array{label: string, eta: string, fee: int, free_over: int}>
     */
    public static function deliveryZones(): array
    {
        $zones = self::DELIVERY_ZONES;
        if (Facade::getFacadeApplication() !== null) {
            $zones['inside_dhaka']['fee'] = max(0, StoreSetting::intVal('shipping_inside_dhaka_fee', 60));
            $zones['inside_dhaka']['free_over'] = max(0, StoreSetting::intVal('shipping_inside_dhaka_free_over', 3000));
            $zones['sub_dhaka']['fee'] = max(0, StoreSetting::intVal('shipping_sub_dhaka_fee', 90));
            $zones['sub_dhaka']['free_over'] = max(0, StoreSetting::intVal('shipping_sub_dhaka_free_over', 4000));
            $zones['outside_dhaka']['fee'] = max(0, StoreSetting::intVal('shipping_outside_dhaka_fee', 120));
            $zones['outside_dhaka']['free_over'] = max(0, StoreSetting::intVal('shipping_outside_dhaka_free_over', 5000));
        }

        return $zones;
    }

    /**
     * Calculate shipping cost for a delivery zone and subtotal.
     */
    public static function calculateShipping(string $zone, float $subtotal): float
    {
        $zones = self::deliveryZones();
        $config = $zones[$zone] ?? $zones['outside_dhaka'];

        if ($subtotal <= 0 || $config['free_over'] > 0 && $subtotal >= $config['free_over']) {
            return 0.0;
        }

        return (float) $config['fee'];
    }

    /**
     * Infer the default delivery zone from division and district.
     */
    public static function resolveZone(string $division, string $district): string
    {
        if ($district === 'Dhaka') {
            return 'inside_dhaka';
        }

        if ($division === 'Dhaka' && in_array($district, ['Gazipur', 'Narayanganj', 'Manikganj', 'Munshiganj'], true)) {
            return 'sub_dhaka';
        }

        return 'outside_dhaka';
    }

    /**
     * All 64 districts of Bangladesh sorted alphabetically.
     *
     * @return list<string>
     */
    public static function allDistricts(): array
    {
        $districts = [];
        foreach (self::divisions() as $list) {
            foreach ($list as $district) {
                $districts[] = $district;
            }
        }
        sort($districts);

        return $districts;
    }

    /**
     * Resolve the parent division name for a given Bangladesh district.
     */
    public static function divisionForDistrict(string $district): string
    {
        foreach (self::divisions() as $division => $list) {
            if (in_array($district, $list, true)) {
                return $division;
            }
        }

        return 'Dhaka';
    }

    /**
     * All 64 Bangladesh districts mapped to their Thanas, Metro Areas, and Upazilas.
     *
     * @return array<string, list<string>>
     */
    public static function districtThanas(): array
    {
        return [
            'Bagerhat' => ['Bagerhat Sadar', 'Chitalmari', 'Fakirhat', 'Kachua', 'Mollahat', 'Mongla', 'Morrelganj', 'Rampal', 'Sarankhola'],
            'Bandarban' => ['Alikadam', 'Bandarban Sadar', 'Lama', 'Naikhongchhari', 'Rowangchhari', 'Ruma', 'Thanchi'],
            'Barguna' => ['Amtali', 'Bamna', 'Barguna Sadar', 'Betagi', 'Patharghata', 'Taltali'],
            'Barishal' => ['Agailjhara', 'Babuganj', 'Bakerganj', 'Banaripara', 'Barishal Sadar (Kotwali)', 'Gaurnadi', 'Hizla', 'Mehendiganj', 'Muladi', 'Wazirpur', 'Airport (Barishal)', 'Bandar (Barishal)', 'Kawnia'],
            'Bhola' => ['Bhola Sadar', 'Burhanuddin', 'Char Fasson', 'Daulatkhan', 'Lalmohan', 'Manpura', 'Tazumuddin'],
            'Bogura' => ['Adamdighi', 'Bogura Sadar', 'Dhunat', 'Dhupchanchia', 'Gabtali', 'Kahaloo', 'Nandigram', 'Sariakandi', 'Shajahanpur', 'Sherpur', 'Shibganj', 'Sonatala'],
            'Brahmanbaria' => ['Akhaura', 'Ashuganj', 'Bancharampur', 'Bijoynagar', 'Brahmanbaria Sadar', 'Kasba', 'Nabinagar', 'Nasirnagar', 'Sarail'],
            'Chandpur' => ['Chandpur Sadar', 'Faridganj', 'Haimchar', 'Haziganj', 'Kachua', 'Matlab Dakshin', 'Matlab Uttar', 'Shahrasti'],
            'Chapainawabganj' => ['Bholahat', 'Chapainawabganj Sadar', 'Gomastapur', 'Nachole', 'Shibganj'],
            'Chattogram' => [
                'Agrabad / Double Mooring', 'Akbarshah', 'Bakalia', 'Bandar', 'Bayazid Bostami', 'Chandgaon', 'Chawkbazar',
                'EPZ', 'Halishahar', 'Karnaphuli', 'Khulshi', 'Kotwali', 'Pahartali', 'Panchlaish', 'Patenga', 'Sadarghat',
                'Anwara', 'Banshkhali', 'Boalkhali', 'Chandanaish', 'Fatikchhari', 'Hathazari', 'Lohagara', 'Mirsharai',
                'Patiya', 'Rangunia', 'Raozan', 'Sandwip', 'Satkania', 'Sitakunda',
            ],
            'Chuadanga' => ['Alamdanga', 'Chuadanga Sadar', 'Damurhuda', 'Jibannagar'],
            "Cox's Bazar" => ['Chakaria', "Cox's Bazar Sadar", 'Eidgaon', 'Kutubdia', 'Maheshkhali', 'Pekua', 'Ramu', 'Teknaf', 'Ukhiya'],
            'Cumilla' => [
                'Barura', 'Brahmanpara', 'Burichang', 'Chandina', 'Chauddagram', 'Cumilla Adarsha Sadar', 'Cumilla Sadar Dakshin',
                'Daudkandi', 'Debidwar', 'Homna', 'Laksam', 'Lalmai', 'Meghna', 'Monohargonj', 'Muradnagar', 'Nangalkot', 'Titas',
            ],
            'Dhaka' => [
                'Adabor', 'Badda', 'Banani', 'Bangshal', 'Bimanbandar', 'Cantonment', 'Chawkbazar', 'Dakshinkhan',
                'Darus Salam', 'Demra', 'Dhanmondi', 'Gendaria', 'Gulshan', 'Hatirjheel', 'Hazaribagh', 'Jatrabari',
                'Kadamtali', 'Kafrul', 'Kalabagan', 'Kamrangirchar', 'Khilgaon', 'Khilkhet', 'Kotwali', 'Lalbagh',
                'Mirpur Model', 'Mohammadpur', 'Motijheel', 'Mugda', 'New Market', 'Pallabi', 'Paltan', 'Ramna',
                'Rampura', 'Rupnagar', 'Sabujbagh', 'Shah Ali', 'Shahbagh', 'Shahjahanpur', 'Sher-e-Bangla Nagar',
                'Shyampur', 'Sutrapur', 'Tejgaon', 'Tejgaon Industrial', 'Turag', 'Uttara East', 'Uttara West',
                'Uttarkhan', 'Vatara', 'Wari', 'Dhamrai', 'Dohar', 'Keraniganj', 'Nawabganj', 'Savar', 'Ashulia',
            ],
            'Dinajpur' => ['Birampur', 'Birganj', 'Biral', 'Bochaganj', 'Chirirbandar', 'Dinajpur Sadar', 'Fulbari', 'Ghoraghat', 'Hakimpur', 'Kaharole', 'Khansama', 'Nawabganj', 'Parbatipur'],
            'Faridpur' => ['Alfadanga', 'Bhanga', 'Boalmari', 'Charbhadrasan', 'Faridpur Sadar', 'Madhukhali', 'Nagarkanda', 'Sadarpur', 'Saltha'],
            'Feni' => ['Chhagalnaiya', 'Daganbhuiyan', 'Feni Sadar', 'Fulgazi', 'Parshuram', 'Sonagazi'],
            'Gaibandha' => ['Fulchhari', 'Gaibandha Sadar', 'Gobindaganj', 'Palashbari', 'Sadullapur', 'Saghata', 'Sundarganj'],
            'Gazipur' => ['Gazipur Sadar', 'Kaliakair', 'Kaliganj', 'Kapasia', 'Sreepur', 'Tongi East', 'Tongi West', 'Konabari', 'Kashimpur', 'Gacha', 'Pubail', 'Basan'],
            'Gopalganj' => ['Gopalganj Sadar', 'Kashiani', 'Kotalipara', 'Muksudpur', 'Tungipara'],
            'Habiganj' => ['Ajmiriganj', 'Bahubal', 'Baniachong', 'Chunarughat', 'Habiganj Sadar', 'Lakhai', 'Madhabpur', 'Nabiganj', 'Shaistaganj'],
            'Jamalpur' => ['Bakshiganj', 'Dewanganj', 'Islampur', 'Jamalpur Sadar', 'Madarganj', 'Melandaha', 'Sarishabari'],
            'Jashore' => ['Abhaynagar', 'Bagherpara', 'Chaugachha', 'Jashore Sadar', 'Jhikargachha', 'Keshabpur', 'Manirampur', 'Sharsha'],
            'Jhalokati' => ['Jhalokati Sadar', 'Kathalia', 'Nalchity', 'Rajapur'],
            'Jhenaidah' => ['Harinakunda', 'Jhenaidah Sadar', 'Kaliganj', 'Kotchandpur', 'Maheshpur', 'Shailkupa'],
            'Joypurhat' => ['Akkelpur', 'Joypurhat Sadar', 'Kalai', 'Khetlal', 'Panchbibi'],
            'Khagrachhari' => ['Dighinala', 'Guimara', 'Khagrachhari Sadar', 'Lakshmichhari', 'Mahalchhari', 'Manikchhari', 'Matiranga', 'Panchhari', 'Ramgarh'],
            'Khulna' => [
                'Aranghata', 'Daulatpur', 'Harintana', 'Khalishpur', 'Khan Jahan Ali', 'Khulna Sadar', 'Labanchara', 'Sonadanga',
                'Batiaghata', 'Dacope', 'Dighalia', 'Dumuria', 'Koyra', 'Paikgachha', 'Phultala', 'Rupsha', 'Terokhada',
            ],
            'Kishoreganj' => ['Austagram', 'Bajitpur', 'Bhairab', 'Hossainpur', 'Itna', 'Karimganj', 'Katiadi', 'Kishoreganj Sadar', 'Kuliarchar', 'Mithamain', 'Nikli', 'Pakundia', 'Tarail'],
            'Kurigram' => ['Bhurungamari', 'Char Rajibpur', 'Chilmari', 'Kurigram Sadar', 'Nageshwari', 'Phulbari', 'Rajarhat', 'Raomari', 'Ulipur'],
            'Kushtia' => ['Bheramara', 'Daulatpur', 'Khoksa', 'Kumarkhali', 'Kushtia Sadar', 'Mirpur'],
            'Lakshmipur' => ['Kamalnagar', 'Lakshmipur Sadar', 'Raipur', 'Ramganj', 'Ramgati'],
            'Lalmonirhat' => ['Aditmari', 'Hatibandha', 'Kaliganj', 'Lalmonirhat Sadar', 'Patgram'],
            'Madaripur' => ['Dasar', 'Kalkini', 'Madaripur Sadar', 'Rajoir', 'Shibchar'],
            'Magura' => ['Magura Sadar', 'Mohammadpur', 'Shalikha', 'Sreepur'],
            'Manikganj' => ['Daulatpur', 'Ghior', 'Harirampur', 'Manikganj Sadar', 'Saturia', 'Shivalaya', 'Singair'],
            'Meherpur' => ['Gangni', 'Meherpur Sadar', 'Mujibnagar'],
            'Moulvibazar' => ['Barlekha', 'Juri', 'Kamalganj', 'Kulaura', 'Moulvibazar Sadar', 'Rajnagar', 'Sreemangal'],
            'Munshiganj' => ['Gazaria', 'Lohajang', 'Munshiganj Sadar', 'Sirajdikhan', 'Sreenagar', 'Tongibari'],
            'Mymensingh' => ['Bhaluka', 'Dhobaura', 'Fulbaria', 'Gaffargaon', 'Gauripur', 'Haluaghat', 'Ishwarganj', 'Muktagachha', 'Mymensingh Sadar', 'Nandail', 'Phulpur', 'Tarakanda', 'Trishal'],
            'Naogaon' => ['Atrai', 'Badalgachhi', 'Dhamoirhat', 'Manda', 'Mohadevpur', 'Naogaon Sadar', 'Niamatpur', 'Patnitala', 'Porsha', 'Raninagar', 'Sapahar'],
            'Narail' => ['Kalia', 'Lohagara', 'Narail Sadar'],
            'Narayanganj' => ['Araihazar', 'Bandar', 'Fatullah', 'Narayanganj Sadar', 'Rupganj', 'Siddhirganj', 'Sonargaon'],
            'Narsingdi' => ['Belabo', 'Monohardi', 'Narsingdi Sadar', 'Palash', 'Raipura', 'Shibpur'],
            'Natore' => ['Bagatipara', 'Baraigram', 'Gurudaspur', 'Lalpur', 'Naldanga', 'Natore Sadar', 'Singra'],
            'Netrokona' => ['Atpara', 'Barhatta', 'Durgapur', 'Kalmakanda', 'Kendua', 'Khaliajuri', 'Madan', 'Mohanganj', 'Netrokona Sadar', 'Purbadhala'],
            'Nilphamari' => ['Dimla', 'Domar', 'Jaldhaka', 'Kishoreganj', 'Nilphamari Sadar', 'Saidpur'],
            'Noakhali' => ['Begumganj', 'Chatkhil', 'Companiganj', 'Hatiya', 'Kabirhat', 'Noakhali Sadar (Sudharam)', 'Senbagh', 'Sonaimuri', 'Subarnachar'],
            'Pabna' => ['Atgharia', 'Bera', 'Bhangura', 'Chatmohar', 'Faridpur', 'Ishwardi', 'Pabna Sadar', 'Santhia', 'Sujanagar'],
            'Panchagarh' => ['Atwari', 'Boda', 'Debiganj', 'Panchagarh Sadar', 'Tetulia'],
            'Patuakhali' => ['Bauphal', 'Dashmina', 'Dumki', 'Galachipa', 'Kalapara', 'Mirzaganj', 'Patuakhali Sadar', 'Rangabali'],
            'Pirojpur' => ['Bhandaria', 'Indurkani', 'Kawkhali', 'Mathbaria', 'Nazirpur', 'Nesarabad (Swarupkathi)', 'Pirojpur Sadar'],
            'Rajbari' => ['Baliakandi', 'Goalandaghat', 'Kalukhali', 'Pangsha', 'Rajbari Sadar'],
            'Rajshahi' => [
                'Boalia', 'Chandrima', 'Damkura', 'Kashiadanga', 'Katakhali', 'Motihar', 'Rajpara', 'Shah Makhdum',
                'Bagha', 'Bagmara', 'Charghat', 'Durgapur', 'Godagari', 'Mohanpur', 'Paba', 'Puthia', 'Tanore',
            ],
            'Rangamati' => ['Baghaichhari', 'Barkal', 'Belaichhari', 'Juraichhari', 'Kaptai', 'Kawkhali', 'Langadu', 'Naniarchar', 'Rajasthali', 'Rangamati Sadar'],
            'Rangpur' => ['Badarganj', 'Gangachhara', 'Kaunia', 'Mithapukur', 'Pirgachha', 'Pirganj', 'Rangpur Sadar', 'Taraganj', 'Haragachh', 'Mahiganj', 'Tajhat'],
            'Satkhira' => ['Assasuni', 'Debhata', 'Kalaroa', 'Kaliganj', 'Satkhira Sadar', 'Shyamnagar', 'Tala'],
            'Shariatpur' => ['Bhedarganj', 'Damudya', 'Gosairhat', 'Naria', 'Shariatpur Sadar', 'Zajira'],
            'Sherpur' => ['Jhenaigati', 'Nakla', 'Nalitabari', 'Sherpur Sadar', 'Sreebardi'],
            'Sirajganj' => ['Belkuchi', 'Chauhali', 'Kamarkhanda', 'Kazipur', 'Raiganj', 'Shahjadpur', 'Sirajganj Sadar', 'Tarash', 'Ullapara'],
            'Sunamganj' => ['Bishwamvarpur', 'Chhatak', 'Dakshin Sunamganj (Shantiganj)', 'Derai', 'Dharamapasha', 'Dowarabazar', 'Jagannathpur', 'Jamalganj', 'Madhyanagar', 'Sullah', 'Sunamganj Sadar', 'Tahirpur'],
            'Sylhet' => [
                'Airport (Sylhet)', 'Jalalabad', 'Kotwali (Sylhet)', 'Moglabazar', 'Shahporan', 'South Surma',
                'Balaganj', 'Beanibazar', 'Bishwanath', 'Companiganj', 'Fenchuganj', 'Golapganj', 'Gowainghat',
                'Jaintiapur', 'Kanaighat', 'Osmani Nagar', 'Sylhet Sadar', 'Zakiganj',
            ],
            'Tangail' => ['Basail', 'Bhuapur', 'Delduar', 'Dhanbari', 'Ghatail', 'Gopalpur', 'Kalihati', 'Madhupur', 'Mirzapur', 'Nagarpur', 'Sakhipur', 'Tangail Sadar'],
            'Thakurgaon' => ['Baliadangi', 'Haripur', 'Pirganj', 'Ranisankail', 'Thakurgaon Sadar'],
        ];
    }

    /**
     * Return valid Thana / Upazila names for a given Bangladesh district.
     *
     * @return list<string>
     */
    public static function thanasForDistrict(?string $district): array
    {
        if (! $district) {
            return [];
        }

        return self::districtThanas()[$district] ?? [];
    }

    /**
     * Build the external courier tracking URL for a consigned Bangladesh parcel, if supported.
     */
    public static function courierTrackingUrl(?string $courier, ?string $trackingCode): ?string
    {
        $code = trim((string) $trackingCode);
        if (! $courier || $code === '' || ! isset(self::COURIERS[$courier])) {
            return null;
        }

        $template = self::COURIERS[$courier]['track_url'] ?? null;
        if (! $template) {
            return null;
        }

        return str_replace('{code}', rawurlencode($code), $template);
    }

    /**
     * Neutralize spreadsheet formula injection when exporting CSV cells.
     */
    public static function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
            return "'".$str;
        }

        return $str;
    }
}
