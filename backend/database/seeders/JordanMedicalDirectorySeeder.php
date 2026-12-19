<?php

namespace Database\Seeders;

use App\Models\CenterDevice;
use App\Models\CenterProcedure;
use App\Models\MedicalCenter;
use App\Models\MedicalDevice;
use App\Models\MedicalProcedure;
use App\Models\ProcedureDevice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JordanMedicalDirectorySeeder extends Seeder
{
    /**
     * Seed public provider details and imaging services confirmed on official sites.
     * This directory deliberately creates no appointment slots; live availability
     * must be supplied by the provider through the admin dashboard.
     *
     * Sources:
     * https://www.khcc.jo/en/khcf-contact-us
     * https://www.khcc.jo/en/radiology
     * https://www.khmc.jo/en/departments/diagnostic-and-interventional-radiology-department/
     * https://www.jordan-hospital.com/en/
     * https://www.just.edu.jo/FacultiesandDepartments/FacultyofMedicine/Departments/DiagnosticRadiology/Pages/Welcome.aspx
     * https://www.kauh.edu.jo/Admin_Site/Doctors/Files/fb357ebd-393d-4cd4-8a4f-e36720d3ecf4.pdf
     * https://www.jea.org.jo/EBV4.0/Root_Storage/AR/دليل_الشبكة_الطبية_2026.pdf
     * https://hcac.jo/Accreditation/Accredited-Organizations
     * https://moh.gov.jo/EN/List/Ministry_of_Health_Hospitals__
     */
    public function run(): void
    {
        $providers = [
            [
                'name' => 'مركز الحسين للسرطان | King Hussein Cancer Center',
                'city' => 'عمّان',
                'address' => 'شارع الملكة رانيا، بجانب الجامعة الأردنية، عمّان',
                'phone' => '+962 6 530 0460',
                'email' => null,
                'description' => 'يعلن المركز عن خدمات تصوير تشخيصي تشمل الرنين المغناطيسي، الطبقي المحوري، الألتراساوند، والأشعة العامة.',
                'website_url' => 'https://www.khcc.jo/',
                'services' => ['mri', 'ct', 'ultrasound', 'xray', 'mammography'],
            ],
            [
                'name' => 'مستشفى ومركز الخالدي الطبي | Al Khalidi Hospital & Medical Center',
                'city' => 'عمّان',
                'address' => 'شارع ابن خلدون 39، الدوار الرابع، جبل عمّان',
                'phone' => '+962 6 464 4281 ext. 504',
                'email' => 'info@khmc.jo',
                'description' => 'يعلن قسم الأشعة عن خدمات MRI 3T وCT متعدد الشرائح والأشعة الرقمية والألتراساوند وتصوير الثدي.',
                'website_url' => 'https://www.khmc.jo/',
                'services' => ['mri', 'ct', 'ultrasound', 'xray', 'mammography'],
            ],
            [
                'name' => 'مستشفى الأردن | Jordan Hospital',
                'city' => 'عمّان',
                'address' => 'جبل عمّان، شارع الملكة نور، عمّان 11152',
                'phone' => '+962 6 560 8080',
                'email' => 'info@jordan-hospital.com',
                'description' => 'يعلن المستشفى عن خدمات رنين مغناطيسي 3T ومفراس طبقي. تواصل مع المستشفى لتأكيد نوع الفحص والتوفر.',
                'website_url' => 'https://www.jordan-hospital.com/en/',
                'services' => ['mri', 'ct'],
            ],
            [
                'name' => 'مستشفى الملك المؤسس عبدالله الجامعي | King Abdullah University Hospital',
                'city' => 'إربد',
                'address' => 'الرمثا، إربد، الأردن',
                'phone' => '+962 2 720 0600',
                'email' => null,
                'description' => 'مستشفى جامعي في شمال الأردن. قسم الأشعة يعلن عن خدمات تصوير تشخيصي وتداخلي.',
                'website_url' => 'https://www.kauh.edu.jo/',
                'services' => ['mri', 'ct', 'petct', 'mammography'],
            ],
            ['name' => 'مركز غزلان للأشعة والرنين المغناطيسي', 'city' => 'عمّان', 'address' => 'الوحدات، عمّان', 'phone' => '064738487', 'email' => null, 'description' => 'مركز تصوير طبي في منطقة الوحدات بعمّان، ويركّز بحسب بيانات الدليل على فحوصات الرنين المغناطيسي. يمكن للمريض التواصل معه للاستفسار عن نوع الفحص المناسب، المواعيد، تعليمات التحضير، والتكلفة قبل الزيارة.', 'services' => ['mri']],
            ['name' => 'المركز الوطني الاستشاري للأشعة', 'city' => 'البلقاء', 'address' => 'السلط، وادي الشجرة', 'phone' => '0790357955', 'email' => null, 'description' => 'مركز أشعة تشخيصية مدرج في دليل الشبكة الطبية الأردنية 2026. تواصل مع المركز لتأكيد أنواع الفحوصات والتوفر.', 'services' => ['diagnostic']],
            ['name' => 'مركز ضياء السماء للأشعة', 'city' => 'مادبا', 'address' => 'مادبا', 'phone' => '053251817', 'email' => null, 'description' => 'مركز أشعة مدرج في دليل الشبكة الطبية الأردنية 2026. تواصل مع المركز لتأكيد أنواع الفحوصات والتوفر.', 'services' => ['diagnostic']],
            ['name' => 'مركز أبو سارة للأشعة', 'city' => 'الزرقاء', 'address' => 'شارع الملك حسين، الزرقاء', 'phone' => '053965650', 'email' => null, 'description' => 'مركز أشعة مدرج في دليل الشبكة الطبية الأردنية 2026. تواصل مع المركز لتأكيد أنواع الفحوصات والتوفر.', 'services' => ['diagnostic']],
            ['name' => 'شركة الأثير للتصوير الشعاعي', 'city' => 'إربد', 'address' => 'شارع الأمير حسن، إربد', 'phone' => '027100029', 'email' => null, 'description' => 'مركز تصوير شعاعي مدرج في دليل الشبكة الطبية الأردنية 2026. تواصل مع المركز لتأكيد أنواع الفحوصات والتوفر.', 'services' => ['diagnostic']],
            ['name' => 'مركز جرش للأشعة التشخيصية', 'city' => 'جرش', 'address' => 'قرب الاتصالات القديمة، جرش', 'phone' => '0777337834', 'email' => null, 'description' => 'مركز أشعة تشخيصية مدرج في دليل الشبكة الطبية الأردنية 2026. تواصل مع المركز لتأكيد أنواع الفحوصات والتوفر.', 'services' => ['diagnostic']],
            ['name' => 'مركز الجنوب للأشعة', 'city' => 'الكرك', 'address' => 'شارع الإيطالي، الكرك', 'phone' => '032354311', 'email' => null, 'description' => 'مركز أشعة مدرج في دليل الشبكة الطبية الأردنية 2026. تواصل مع المركز لتأكيد أنواع الفحوصات والتوفر.', 'services' => ['diagnostic']],
            ['name' => 'عيادة الدكتور بلال البدادية للأشعة التشخيصية', 'city' => 'الطفيلة', 'address' => 'الحما السمرّا، الطفيلة', 'phone' => '0798356435', 'email' => null, 'description' => 'عيادة أشعة تشخيصية مدرجة في دليل الشبكة الطبية الأردنية 2026. تواصل مع العيادة لتأكيد أنواع الفحوصات والتوفر.', 'services' => ['diagnostic']],
            ['name' => 'مركز معان للأشعة التشخيصية', 'city' => 'معان', 'address' => 'حي المستشفى، معان', 'phone' => '032136444', 'email' => null, 'description' => 'مركز أشعة تشخيصية مدرج في دليل الشبكة الطبية الأردنية 2026. تواصل مع المركز لتأكيد أنواع الفحوصات والتوفر.', 'services' => ['diagnostic']],
            ['name' => 'مركز الأشعة التخصصي', 'city' => 'العقبة', 'address' => 'مقابل مستشفى الأميرة هيا العسكري، العقبة', 'phone' => '032030130', 'email' => null, 'description' => 'مركز أشعة مدرج في دليل الشبكة الطبية الأردنية 2026. تواصل مع المركز لتأكيد أنواع الفحوصات والتوفر.', 'services' => ['diagnostic']],
            ['name' => 'مستشفى الإيمان الحكومي | Al Iman Governmental Hospital', 'city' => 'عجلون', 'address' => 'عجلون، الأردن', 'phone' => '026421914', 'email' => null, 'description' => 'مستشفى الإيمان مدرج لدى هيئة اعتماد المؤسسات الصحية كوحدة تصوير للثدي معتمدة. تواصل مع المستشفى لتأكيد الخدمات والمواعيد.', 'services' => ['mammography']],
            ['name' => 'مستشفى النسائية والأطفال | Mafraq Women and Children Hospital', 'city' => 'المفرق', 'address' => 'المفرق، الأردن', 'phone' => '026236201', 'email' => null, 'description' => 'وحدة تصوير الثدي بالمستشفى مدرجة ضمن وحدات تصوير الثدي المعتمدة لدى هيئة اعتماد المؤسسات الصحية. تواصل مع المستشفى لتأكيد الخدمات والمواعيد.', 'services' => ['mammography']],
        ];

        $catalog = [
            'mri' => [
                'device' => ['name' => 'MRI scanner', 'type' => 'MRI', 'description' => 'خدمة تصوير بالرنين المغناطيسي مدرجة لدى المركز. اتصل للتأكد من نوع الفحص والتوفر.', 'preparation_instructions' => 'تعليمات التحضير تختلف حسب الفحص؛ يرجى التأكد من المركز.'],
                'procedure' => ['name' => 'MRI Scan', 'description' => 'تصوير تشخيصي بالرنين المغناطيسي. يحدد المركز الفحوصات المتاحة وتعليمات التحضير.', 'preparation_instructions' => 'اتبع التعليمات التي يزوّدك بها مركز التصوير.'],
            ],
            'ct' => [
                'device' => ['name' => 'CT scanner', 'type' => 'CT', 'description' => 'Computed tomography service listed by this provider.', 'preparation_instructions' => 'Preparation depends on the scan. Confirm instructions with the center.'],
                'procedure' => ['name' => 'CT Scan', 'description' => 'Computed tomography imaging.', 'preparation_instructions' => 'Follow the instructions provided by the imaging center.'],
            ],
            'ultrasound' => [
                'device' => ['name' => 'Ultrasound equipment', 'type' => 'Ultrasound', 'description' => 'Ultrasound imaging service listed by this provider.', 'preparation_instructions' => 'Preparation depends on the examination. Confirm instructions with the center.'],
                'procedure' => ['name' => 'Ultrasound', 'description' => 'Diagnostic ultrasound imaging.', 'preparation_instructions' => 'Follow the instructions provided by the imaging center.'],
            ],
            'xray' => [
                'device' => ['name' => 'Digital X-ray equipment', 'type' => 'X-ray', 'description' => 'General X-ray imaging service listed by this provider.', 'preparation_instructions' => 'Confirm any preparation with the imaging center.'],
                'procedure' => ['name' => 'X-ray', 'description' => 'General X-ray imaging.', 'preparation_instructions' => 'Follow the instructions provided by the imaging center.'],
            ],
            'mammography' => [
                'device' => ['name' => 'Mammography equipment', 'type' => 'Mammography', 'description' => 'Breast imaging service listed by this provider.', 'preparation_instructions' => 'Confirm preparation and appointment details with the center.'],
                'procedure' => ['name' => 'Mammography', 'description' => 'Diagnostic breast imaging.', 'preparation_instructions' => 'Follow the instructions provided by the imaging center.'],
            ],
            'petct' => [
                'device' => ['name' => 'PET-CT scanner', 'type' => 'PET-CT', 'description' => 'PET-CT imaging service listed by this provider.', 'preparation_instructions' => 'Preparation depends on the examination. Confirm instructions with the center.'],
                'procedure' => ['name' => 'PET-CT Scan', 'description' => 'Combined positron emission tomography and computed tomography imaging.', 'preparation_instructions' => 'Follow the instructions provided by the imaging center.'],
            ],
            'diagnostic' => [
                'device' => ['name' => 'خدمات الأشعة التشخيصية', 'type' => 'Radiology', 'description' => 'خدمات تصوير وأشعة تشخيصية مدرجة لهذا المركز. اتصل بالمركز للتأكد من نوع الجهاز والفحص المتاح.', 'preparation_instructions' => 'يرجى التواصل مع المركز للتأكد من نوع الفحص وتعليمات التحضير.'],
                'procedure' => ['name' => 'الأشعة التشخيصية', 'description' => 'تواصل مع المركز لمعرفة أنواع التصوير المتاحة لديه.', 'preparation_instructions' => 'اتبع التعليمات التي يزوّدك بها مركز التصوير.'],
            ],
        ];

        foreach ($providers as $providerData) {
            $services = $providerData['services'];
            unset($providerData['services']);

            if (in_array('diagnostic', $services, true)) {
                $providerData['description'] = 'مركز تصوير طبي وأشعة تشخيصية في '.$providerData['city'].'، مدرج في دليل الشبكة الطبية الأردنية لعام 2026. تختلف أنواع الفحوصات وتجهيزاتها بين المراكز؛ يرجى الاتصال للتأكد من الفحص المطلوب وتعليمات التحضير والمواعيد.';
            }

            $center = MedicalCenter::query()->updateOrCreate(
                ['name' => $providerData['name'], 'city' => $providerData['city']],
                $providerData,
            );

            foreach ($services as $serviceKey) {
                $service = $catalog[$serviceKey];
                $device = MedicalDevice::query()->updateOrCreate(['name' => $service['device']['name']], $service['device']);
                $procedure = MedicalProcedure::query()->updateOrCreate(['name' => $service['procedure']['name']], $service['procedure']);

                CenterDevice::query()->updateOrCreate(
                    ['medical_center_id' => $center->id, 'medical_device_id' => $device->id],
                    ['status' => 'unavailable', 'notes' => 'Publicly listed service. Online appointment availability has not been provided to ScanJO.'],
                );

                CenterProcedure::query()->firstOrCreate([
                    'medical_center_id' => $center->id,
                    'medical_procedure_id' => $procedure->id,
                ]);

                ProcedureDevice::query()->firstOrCreate([
                    'medical_procedure_id' => $procedure->id,
                    'medical_device_id' => $device->id,
                ]);
            }
        }

        // Remove duplicate Arabic MRI aliases introduced during an earlier catalog edit.
        $arabicMriProcedure = MedicalProcedure::query()->where('name', 'MRI Scan | تصوير بالرنين المغناطيسي')->first();
        if ($arabicMriProcedure) {
            DB::table('center_procedures')->where('medical_procedure_id', $arabicMriProcedure->id)->delete();
            DB::table('procedure_devices')->where('medical_procedure_id', $arabicMriProcedure->id)->delete();
            $arabicMriProcedure->delete();
        }

        $arabicMriDevice = MedicalDevice::query()->where('name', 'جهاز الرنين المغناطيسي MRI')->first();
        if ($arabicMriDevice) {
            DB::table('center_devices')->where('medical_device_id', $arabicMriDevice->id)->delete();
            DB::table('procedure_devices')->where('medical_device_id', $arabicMriDevice->id)->delete();
            $arabicMriDevice->delete();
        }
    }
}
