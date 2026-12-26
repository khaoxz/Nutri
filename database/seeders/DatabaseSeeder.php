<?php

namespace Database\Seeders;

use App\Models\Contact;
use App\Models\MealPlan;
use App\Models\Patient;
use App\Models\User;
use App\Models\WhatsAppLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Siembra datos realistas de un consultorio de nutrición en México.
     */
    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Renata Morales',
            'email' => 'admin@nutridesk.test',
        ]);

        $nutritionist = User::factory()->nutritionist()->create([
            'name' => 'Carlos Mendoza',
            'email' => 'nutriologo@nutridesk.test',
        ]);

        User::factory()->assistant()->create([
            'name' => 'Lucía Herrera',
            'email' => 'asistente@nutridesk.test',
        ]);

        $patients = $this->seedPatients($admin, $nutritionist);
        $this->seedContacts($patients, $nutritionist);
        $plans = $this->seedMealPlans($patients, $admin, $nutritionist);
        $this->seedWhatsAppLogs($plans);
    }

    /**
     * @return list<Patient>
     */
    private function seedPatients(User $admin, User $nutritionist): array
    {
        $names = [
            'María Fernanda López Hernández',
            'José Luis Martínez García',
            'Ana Sofía Ramírez Cruz',
            'Carlos Eduardo Hernández Ruiz',
            'Valeria Guadalupe Torres Flores',
            'Luis Ángel Sánchez Morales',
            'Daniela Paola Gómez Reyes',
            'Jorge Alberto Díaz Vázquez',
            'Mariana Jiménez Castro',
            'Ricardo Emmanuel Ortiz Romero',
            'Fernanda Castillo Mendoza',
            'Andrés Felipe Núñez Guzmán',
            'Paola Andrea Ríos Salazar',
            'Héctor Manuel Vargas Peña',
            'Ximena Alejandra Cruz Aguilar',
            'Emiliano Reyes Herrera',
            'Regina Isabel Medina Campos',
            'Santiago de Jesús Luna Ortiz',
            'Camila Fernanda Soto Navarro',
            'Diego Alejandro Fuentes Rojas',
            'Natalia Guadalupe Chávez Ramos',
            'Iván Santiago Domínguez León',
            'María José Paredes Molina',
            'Bruno César Delgado Vega',
            'Fátima Montserrat Rojas Ibáñez',
            'Óscar Iván Mejía Solís',
            'Renata Sofía Acosta Bravo',
            'Mateo Sebastián Cervantes Rangel',
        ];

        $objectives = [
            'weight_loss', 'weight_loss', 'weight_loss', 'maintenance', 'weight_gain',
            'weight_loss', 'sports_performance', 'weight_loss', 'maintenance', 'clinical',
            'weight_loss', 'weight_gain', 'weight_loss', 'weight_loss', 'maintenance',
            'weight_loss', 'sports_performance', 'weight_loss', 'weight_loss', 'clinical',
            'weight_loss', 'weight_loss', 'weight_gain', 'weight_loss', 'maintenance',
            'weight_loss', 'weight_loss', 'sports_performance',
        ];

        $activityLevels = ['sedentary', 'light', 'moderate', 'active', 'very_active', 'moderate', 'light', 'moderate', 'active', 'sedentary'];
        $allergyPool = [
            null, null, null, 'Intolerancia a la lactosa.',
            null, 'Alergia a los mariscos.', null, null,
            'Alergia a la proteína de la leche de vaca.', null, null, null,
            'Sensibilidad al gluten (no celiaquía diagnosticada).', null, null, null,
            'Alergia a los cacahuates.', null, null, null,
            'Intolerancia a la fructosa.', null, null, null,
            null, null, null, null,
        ];
        $notePool = [
            null,
            'Diagnóstico previo de resistencia a la insulina; en tratamiento con metformina.',
            'Hipertensión arterial controlada con losartán.',
            'Hipotiroidismo compensado con levotiroxina.',
            null,
            'Antecedente de gastritis; evitar irritantes.',
            'Entrenamiento de fuerza 4 veces por semana y running los domingos.',
            null,
            'Embarazo de 14 semanas; seguimiento conjunto con ginecología.',
            'Prediabetes con glucosa en ayuno de 105 mg/dL.',
        ];
        $adherenceNotes = [
            'Buena adherencia al plan; refiere sentirse con más energía.',
            'Cumplió el 80 % de las comidas; dificultad con la cena por horarios laborales.',
            'Refiere ansiedad por comer por las tardes; se ajustan colaciones.',
            'Sin cambios en peso; se revisará porciones y actividad física.',
            'Excelente apego al plan y actividad física constante.',
            'Presentó un evento social el fin de semana; retoma el plan sin culpa.',
            'Mejor tolerancia a las verduras; se aumenta fibra gradualmente.',
            'Reporta mejor descanso y menos inflamación abdominal.',
        ];

        $patients = [];

        foreach ($names as $index => $fullName) {
            $objective = $objectives[$index];
            $sex = $index % 2 === 0 ? 'female' : 'male';
            $height = $sex === 'female'
                ? 155 + (($index * 3) % 16) + 0.5
                : 165 + (($index * 5) % 19) + 0.0;

            [$startWeight, $targetWeight] = match ($objective) {
                'weight_loss' => [66 + (($index * 3) % 26), 0],
                'weight_gain' => [54 + (($index * 2) % 10), 0],
                'maintenance' => [58 + (($index * 3) % 20), 0],
                'sports_performance' => [60 + (($index * 2) % 14), 0],
                default => [68 + (($index * 3) % 18), 0],
            };

            $targetWeight = match ($objective) {
                'weight_loss' => $startWeight - (6 + ($index % 4) * 2),
                'weight_gain' => $startWeight + (4 + ($index % 3)),
                'maintenance' => $startWeight,
                'sports_performance' => $startWeight + 1.5,
                default => $startWeight - (3 + ($index % 3)),
            };

            $status = match (true) {
                $index === 24, $index === 25 => 'inactive',
                $index >= 26 => 'archived',
                default => 'active',
            };

            $birthDate = today()->subYears(22 + (($index * 7) % 38))->subDays(($index * 13) % 330);
            $phone = sprintf('+5255%08d', 20000000 + $index * 137);
            $email = Str::slug($fullName, '.').'@correo.mx';
            $emergencyName = match ($index % 4) {
                0 => 'Jorge López Martínez (esposo)',
                1 => 'Rosa García Núñez (madre)',
                2 => 'Paola Ramírez Cruz (hermana)',
                default => 'Miguel Ángel Torres (padre)',
            };

            /** @var Patient $patient */
            $patient = Patient::factory()->create([
                'user_id' => $index % 3 === 0 ? $admin->id : $nutritionist->id,
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'birth_date' => $birthDate->toDateString(),
                'sex' => $sex,
                'height_cm' => round($height, 1),
                'target_weight_kg' => round($targetWeight, 1),
                'objective' => $objective,
                'activity_level' => $activityLevels[$index % count($activityLevels)],
                'allergies' => $allergyPool[$index % count($allergyPool)],
                'medical_notes' => $notePool[$index % count($notePool)],
                'emergency_contact_name' => $emergencyName,
                'emergency_contact_phone' => sprintf('+5255%08d', 25000000 + $index * 211),
                'status' => $status,
            ]);

            $logCount = match ($status) {
                'active' => 4 + ($index % 5),
                'inactive' => 3,
                default => 2,
            };

            $spanDays = match (true) {
                $index === 0 => 18,
                $index === 1 => 12,
                $index === 2 => 9,
                $status === 'active' => 55 + (($index * 11) % 160),
                default => 120 + (($index * 7) % 70),
            };

            $lastOffset = $status === 'active' ? $index % 6 : 40 + ($index % 25);
            $dates = [];
            for ($j = 0; $j < $logCount; $j++) {
                $progress = $logCount > 1 ? $j / ($logCount - 1) : 1;
                $offset = (int) round($lastOffset + ($spanDays - $lastOffset) * (1 - $progress));
                $dates[] = today()->subDays($offset);
            }

            $createdAt = $dates[0]->subDays(6 + ($index % 5));
            $patient->forceFill([
                'created_at' => $createdAt->startOfDay()->addHours(9 + ($index % 8)),
                'updated_at' => $createdAt->startOfDay()->addHours(9 + ($index % 8)),
            ])->saveQuietly();

            $progressFraction = match ($objective) {
                'weight_loss' => 0.55 + (($index % 5) * 0.08),
                'weight_gain' => 0.6 + (($index % 4) * 0.1),
                'maintenance' => 0.0,
                'sports_performance' => 0.5,
                default => 0.6 + (($index % 3) * 0.1),
            };
            $finalWeight = $startWeight + ($targetWeight - $startWeight) * $progressFraction;

            foreach ($dates as $j => $date) {
                $progress = $logCount > 1 ? $j / ($logCount - 1) : 1;
                $noise = $j === 0 ? 0 : ((($j * 7 + $index) % 5) - 2) * 0.15;
                $oscillation = $objective === 'maintenance' ? sin($j * 1.3 + $index) * 0.7 : 0;
                $weight = round($startWeight + ($finalWeight - $startWeight) * $progress + $noise + $oscillation, 1);

                $bodyFatBase = $sex === 'female' ? 31.5 : 25.0;
                $bodyFat = round(max(14, $bodyFatBase - ($progressFraction > 0 ? 0 : 0) - ($objective === 'weight_loss' ? 2.6 * $progress : 0) + ((($index + $j) % 3) - 1) * 0.4), 1);
                $muscle = round(31 + (($index % 6) * 0.9) + ($objective === 'sports_performance' ? 3.5 : 0) + (($objective === 'weight_loss' ? 1.2 : 0.4) * $progress), 1);
                $waist = round(max(62, 70 + (($index * 3) % 18) + ($weight - $startWeight) * 0.55 + ((($j + $index) % 3) - 1) * 0.5), 1);
                $adherence = 55 + (($index * 11 + $j * 17) % 44);

                $patient->anthropometryLogs()->create([
                    'user_id' => ($j + $index) % 2 === 0 ? $nutritionist->id : $admin->id,
                    'measured_at' => $date->toDateString(),
                    'weight_kg' => $weight,
                    'height_cm' => null,
                    'body_fat_pct' => $bodyFat,
                    'muscle_pct' => $muscle,
                    'waist_cm' => $waist,
                    'adherence_score' => $adherence,
                    'notes' => $adherenceNotes[($index + $j) % count($adherenceNotes)],
                ]);
            }

            $patients[] = $patient->refresh();
        }

        return $patients;
    }

    /**
     * @param  list<Patient>  $patients
     */
    private function seedContacts(array $patients, User $nutritionist): void
    {
        $definitions = [
            ['Laura Jiménez Ríos', 'lead', 'following_up', 'Instagram', 'Pidió información por Instagram para un plan de descenso de peso. Se agendó llamada.', -2],
            ['Diego Armando Salinas', 'lead', 'lead', 'Google Maps', 'Buscó nutriólogo cerca de su trabajo. Interesado en plan para bajar grasa abdominal.', 3],
            ['Claudia Bermúdez Navarro', 'referral', 'following_up', 'Referencia médica', 'Referida por el Dr. Esteban Ruiz (cardiología) para manejo nutricional de hipertensión.', -1],
            ['Sofía Valenzuela Ortiz', 'lead', 'following_up', 'Facebook', 'Preguntó por planes vegetarianos y precio de consulta de seguimiento.', 1],
            ['Rodrigo Cázares Luna', 'referral', 'lead', 'Referencia médica', 'Referido por endocrinología por prediabetes. Enviar formato de historia clínica.', 5],
            ['Mónica Salgado Pineda', 'lead', 'lead', 'Volante en clínica', 'Llenó formato en la feria de salud del mercado. Quiere iniciar en dos semanas.', 6],
            ['Arturo Villanueva Soto', 'lead', 'inactive', 'Instagram', 'No respondió a los mensajes de seguimiento después de tres intentos.', null],
            ['Patricia Estrada Márquez', 'referral', 'inactive', 'Recomendación de paciente', 'Decidió posponer su consulta por cambio de trabajo.', null],
            ['Fernanda Itzel Márquez', 'emergency', 'inactive', 'Ficha de paciente', 'Contacto de emergencia de Mariana Jiménez Castro.', null],
            ['Jorge López Martínez', 'emergency', 'inactive', 'Ficha de paciente', 'Esposo de María Fernanda López Hernández; contacto para emergencias.', null],
            ['Emilio Zúñiga Barrera', 'lead', 'lead', 'Google Maps', 'Solicitó plan para aumento de masa muscular; entrena cinco días por semana.', 2],
            ['Gabriela Ontiveros Ríos', 'lead', 'following_up', 'Recomendación de paciente', 'Llegó por recomendación de Ana Sofía. Interesada en plan familiar.', 4],
            ['Karla Denisse Nava', 'referral', 'following_up', 'Referencia médica', 'Referida por ginecología durante embarazo; requiere valoración nutricional.', 7],
            ['Humberto Aguilar Castañeda', 'lead', 'lead', 'Facebook', 'Pidió menú ejemplo y costos; dar seguimiento el próximo lunes.', 5],
        ];

        foreach ($definitions as $index => $definition) {
            $contact = Contact::factory()->create([
                'user_id' => $nutritionist->id,
                'full_name' => $definition[0],
                'phone' => sprintf('+5255%08d', 30000000 + $index * 173),
                'email' => Str::slug($definition[0], '.').'@correo.mx',
                'kind' => $definition[1],
                'status' => $definition[2],
                'source' => $definition[3],
                'notes' => $definition[4],
                'next_follow_up_at' => $definition[5] !== null ? today()->addDays($definition[5])->toDateString() : null,
            ]);

            unset($contact);
        }

        foreach ([3, 5, 8] as $patientIndex) {
            $patient = $patients[$patientIndex];

            Contact::factory()->convertedTo($patient)->create([
                'user_id' => $nutritionist->id,
                'full_name' => $patient->full_name,
                'phone' => $patient->phone,
                'email' => $patient->email,
                'kind' => 'lead',
                'status' => 'patient',
                'source' => 'Instagram',
                'notes' => 'Convertido en paciente después de su primera consulta.',
                'next_follow_up_at' => null,
            ]);
        }
    }

    /**
     * @param  list<Patient>  $patients
     * @return list<MealPlan>
     */
    private function seedMealPlans(array $patients, User $admin, User $nutritionist): array
    {
        $templates = $this->mealTemplates();
        $statuses = [
            'active', 'active', 'active', 'active', 'active',
            'active', 'active', 'active', 'active', 'active',
            'expired', 'expired', 'expired', 'draft', 'draft', 'archived',
        ];
        $recommendations = [
            "Bebe al menos 2 litros de agua natural al día y evita bebidas azucaradas.\nCocina los alimentos al vapor, a la plancha o al horno; evita frituras.\nRespeta los horarios de tus comidas y no te saltes el desayuno.\nSi un alimento no te gusta o no lo encuentras, sustitúyelo por otro del mismo grupo de equivalencia.",
            "Incluye al menos una porción de verduras en la comida y en la cena.\nMastica despacio y come sin distracciones (sin televisión ni celular).\nPlanifica tu lista del súper con anticipación para cumplir el menú.\nSi comes fuera de casa, elige platillos a la plancha y pide las salsas aparte.",
            "Toma 2 litros de agua simple al día; puedes saborizarla con limón, pepino o hierbabuena.\nRealiza al menos 30 minutos de actividad física moderada cinco días a la semana.\nEvita ultraprocesados y alimentos con azúcares añadidos.\nRegistra tus comidas y compártelo en tu próxima consulta.",
            "Fracciona tus alimentos en 5 comidas al día para mantener estables tus niveles de energía.\nConsume leguminosas al menos tres veces por semana.\nDuerme entre 7 y 8 horas; el descanso también forma parte del tratamiento.\nAcude a tu cita de seguimiento aunque tengas dudas o hayas tenido días difíciles.",
        ];
        $baseTitles = [
            'weight_loss' => 'Plan de descenso de peso',
            'weight_gain' => 'Plan de aumento de peso saludable',
            'maintenance' => 'Plan de mantenimiento saludable',
            'sports_performance' => 'Plan de rendimiento deportivo',
            'clinical' => 'Plan de manejo clínico',
        ];

        $mealOrder = array_keys(MealPlan::MEAL_TYPES);
        $plans = [];

        foreach ($statuses as $index => $status) {
            $patient = $patients[$index];
            $user = $index % 2 === 0 ? $nutritionist : $admin;

            if ($status === 'active') {
                $start = today()->subDays($index % 12);
                $end = $index === 0 ? today()->addDays(3) : today()->addDays(8 + (($index * 3) % 21));
            } elseif ($status === 'expired') {
                $start = today()->subDays(58 + ($index * 4) % 18);
                $end = today()->subDays(18 + ($index * 3) % 14);
            } elseif ($status === 'draft') {
                $start = today()->addDays(1 + ($index % 4));
                $end = $start->addDays(29);
            } else {
                $start = today()->subDays(125 + $index);
                $end = $start->addDays(29);
            }

            /** @var MealPlan $plan */
            $plan = MealPlan::factory()->create([
                'patient_id' => $patient->id,
                'user_id' => $user->id,
                'title' => $baseTitles[$patient->objective] ?? 'Plan alimentario personalizado',
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'days_count' => 5,
                'status' => $status,
                'target_calories' => null,
                'target_protein_g' => null,
                'target_carbs_g' => null,
                'target_fat_g' => null,
                'recommendations' => $recommendations[$index % count($recommendations)],
                'notes' => $index % 4 === 0 ? 'Revisar tolerancia a lácteos en la próxima consulta.' : null,
            ]);

            $rows = [];

            for ($day = 1; $day <= 5; $day++) {
                foreach ($mealOrder as $mealIndex => $mealType) {
                    $options = $templates[$mealType];
                    $optionIndex = ($index * 2 + $day + $mealIndex * 2) % count($options);

                    foreach ($options[$optionIndex] as $item) {
                        $rows[] = [
                            'day_number' => $day,
                            'meal_type' => $mealType,
                            'food' => $item['food'],
                            'portion' => $item['portion'],
                            'equivalence_group' => $item['equivalence_group'],
                            'calories' => $item['calories'],
                            'protein_g' => $item['protein_g'],
                            'carbs_g' => $item['carbs_g'],
                            'fat_g' => $item['fat_g'],
                        ];
                    }
                }
            }

            $plan->items()->createMany($rows);
            $plan->load('items');

            $averages = $plan->averagesPerDay();
            $targetCalories = (int) (round($averages['calories'] / 10) * 10);

            $plan->forceFill([
                'title' => ($baseTitles[$patient->objective] ?? 'Plan alimentario personalizado').' · '.number_format($targetCalories).' kcal',
                'target_calories' => $targetCalories,
                'target_protein_g' => (int) round($averages['protein_g']),
                'target_carbs_g' => (int) round($averages['carbs_g']),
                'target_fat_g' => (int) round($averages['fat_g']),
            ])->saveQuietly();

            $plans[] = $plan->refresh();
        }

        return $plans;
    }

    /**
     * @param  list<MealPlan>  $plans
     */
    private function seedWhatsAppLogs(array $plans): void
    {
        $now = Carbon::now();

        $specs = [
            // [plan index, mode, status, days ago, extra]
            [0, 'cloud', 'delivered', 1, 'delivered'],
            [0, 'quick', 'sent', 5, 'quick'],
            [1, 'quick', 'sent', 2, 'quick'],
            [1, 'cloud', 'delivered', 2, 'delivered'],
            [2, 'cloud', 'failed', 3, 'failed_number'],
            [2, 'cloud', 'delivered', 3, 'delivered'],
            [3, 'cloud', 'delivered', 4, 'delivered'],
            [3, 'cloud', 'failed', 4, 'failed_template'],
            [4, 'cloud', 'queued', 0, 'queued'],
            [5, 'quick', 'sent', 6, 'quick'],
            [5, 'cloud', 'delivered', 6, 'delivered'],
            [6, 'cloud', 'sent', 7, 'sent'],
            [7, 'cloud', 'failed', 8, 'failed_number'],
            [8, 'cloud', 'delivered', 9, 'delivered'],
            [8, 'quick', 'sent', 3, 'quick'],
            [9, 'quick', 'sent', 11, 'quick'],
            [10, 'cloud', 'delivered', 42, 'delivered'],
            [11, 'cloud', 'failed', 36, 'failed_template'],
            [12, 'quick', 'sent', 28, 'quick'],
        ];

        $admin = User::where('email', 'admin@nutridesk.test')->first();
        $nutritionist = User::where('email', 'nutriologo@nutridesk.test')->first();

        foreach ($specs as $specIndex => [$planIndex, $mode, $status, $daysAgo, $extra]) {
            $plan = $plans[$planIndex];
            $patient = $plan->patient;
            $createdAt = $now->copy()->subDays($daysAgo)->subHours(($specIndex * 5) % 9)->subMinutes(($specIndex * 13) % 50);

            $firstName = Str::of($patient->full_name)->explode(' ')->first();
            $message = sprintf(
                'Hola %s, te comparto tu plan de alimentación "%s" de %s, vigente del %s al %s. Cualquier duda, escríbenos por este medio.',
                $firstName,
                $plan->title,
                config('nutricion.clinic.name', 'NutriDesk'),
                $plan->start_date->format('d/m/Y'),
                $plan->end_date->format('d/m/Y'),
            );

            if ($mode === 'quick') {
                $message .= "\n\nPuedes consultar tu plan aquí: https://nutricion.test/meal-plans/{$plan->id}/pdf/public?expires=1790000000&signature=demo";
            }

            $providerMessageId = null;
            $error = null;
            $sentAt = null;
            $deliveredAt = null;

            if ($mode === 'cloud') {
                if ($status !== 'queued') {
                    $providerMessageId = 'wamid.'.strtoupper(Str::random(26));
                }

                if (in_array($status, ['sent', 'delivered'], true)) {
                    $sentAt = $createdAt->copy()->addMinute();
                }

                if ($status === 'delivered') {
                    $deliveredAt = $createdAt->copy()->addMinutes(4);
                }

                if ($status === 'failed') {
                    $error = $extra === 'failed_number'
                        ? 'El número de destino no tiene una cuenta de WhatsApp activa.'
                        : 'No se pudo entregar la plantilla: el idioma configurado no está aprobado.';
                }
            } else {
                $sentAt = $createdAt->copy()->addSeconds(20);
            }

            $log = WhatsAppLog::create([
                'meal_plan_id' => $plan->id,
                'patient_id' => $patient->id,
                'user_id' => $specIndex % 2 === 0 ? $nutritionist?->id : $admin?->id,
                'phone' => $patient->phone,
                'mode' => $mode,
                'status' => $status,
                'message' => $message,
                'provider_message_id' => $providerMessageId,
                'error' => $error,
                'sent_at' => $sentAt,
                'delivered_at' => $deliveredAt,
            ]);

            $log->forceFill([
                'created_at' => $createdAt,
                'updated_at' => $deliveredAt ?? $sentAt ?? $createdAt,
            ])->saveQuietly();

            if (in_array($status, ['sent', 'delivered'], true)) {
                $plan->forceFill(['sent_at' => $plan->sent_at ?? $sentAt])->saveQuietly();
            }
        }
    }

    /**
     * Plantillas de menú mexicano con porciones y macronutrientes aproximados.
     *
     * @return array<string, list<list<array{food: string, portion: string, equivalence_group: string, calories: int, protein_g: float, carbs_g: float, fat_g: float}>>>
     */
    private function mealTemplates(): array
    {
        $item = fn (string $food, string $portion, string $group, int $calories, float $protein, float $carbs, float $fat): array => [
            'food' => $food,
            'portion' => $portion,
            'equivalence_group' => $group,
            'calories' => $calories,
            'protein_g' => $protein,
            'carbs_g' => $carbs,
            'fat_g' => $fat,
        ];

        return [
            'breakfast' => [
                [
                    $item('Omelette de 2 huevos con espinaca', '2 huevos + 1 taza de espinaca', 'Proteínas animales', 190, 16.0, 2.5, 13.0),
                    $item('Pan integral tostado', '1 rebanada (30 g)', 'Cereales y tubérculos', 80, 3.0, 14.0, 1.0),
                    $item('Fresa picada', '1 taza (150 g)', 'Frutas', 50, 1.0, 12.0, 0.4),
                ],
                [
                    $item('Yogur natural sin azúcar', '1 vaso (200 g)', 'Lácteos', 120, 10.0, 8.0, 5.0),
                    $item('Granola sin azúcar', '3 cucharadas (30 g)', 'Cereales y tubérculos', 130, 3.0, 20.0, 4.0),
                    $item('Plátano', '1 pieza mediana (120 g)', 'Frutas', 105, 1.3, 27.0, 0.4),
                ],
                [
                    $item('Avena cocida con leche descremada', '1 taza (240 ml)', 'Cereales y tubérculos', 160, 8.0, 27.0, 3.0),
                    $item('Nuez picada', '1 cucharadita (5 g)', 'Grasas saludables', 35, 0.8, 0.7, 3.3),
                    $item('Manzana en cubos', '1 pieza (150 g)', 'Frutas', 80, 0.4, 21.0, 0.3),
                ],
                [
                    $item('Quesadilla de maíz con queso panela', '1 pieza (60 g)', 'Cereales y tubérculos', 180, 9.0, 20.0, 7.0),
                    $item('Huevo pochado', '1 pieza', 'Proteínas animales', 75, 6.3, 0.4, 5.0),
                    $item('Salsa verde', '2 cucharadas', 'Verduras', 10, 0.4, 2.0, 0.1),
                ],
                [
                    $item('Smoothie de proteína y frutos rojos', '1 vaso (300 ml)', 'Lácteos', 180, 20.0, 22.0, 2.0),
                    $item('Almendras', '10 piezas (12 g)', 'Grasas saludables', 70, 2.6, 2.2, 6.0),
                    $item('Pan integral', '1 rebanada (30 g)', 'Cereales y tubérculos', 80, 3.0, 14.0, 1.0),
                ],
                [
                    $item('Chilaquiles verdes horneados con pollo', '1 taza (200 g)', 'Cereales y tubérculos', 320, 22.0, 28.0, 12.0),
                    $item('Crema light', '1 cucharada (15 g)', 'Lácteos', 20, 1.0, 1.0, 1.5),
                ],
            ],
            'morning_snack' => [
                [
                    $item('Manzana roja', '1 pieza (150 g)', 'Frutas', 80, 0.4, 21.0, 0.3),
                    $item('Crema de cacahuate natural', '1 cucharada (15 g)', 'Grasas saludables', 95, 4.0, 3.0, 8.0),
                ],
                [
                    $item('Yogur griego natural', '1 vaso (150 g)', 'Lácteos', 90, 15.0, 5.0, 1.0),
                    $item('Fresas', '1 taza (150 g)', 'Frutas', 50, 1.0, 12.0, 0.4),
                ],
                [
                    $item('Jícama y pepino con limón', '1 taza (150 g)', 'Verduras', 45, 1.0, 10.0, 0.2),
                    $item('Hummus', '2 cucharadas (30 g)', 'Leguminosas', 70, 3.0, 6.0, 4.0),
                ],
                [
                    $item('Almendras naturales', '15 piezas (18 g)', 'Grasas saludables', 105, 4.0, 4.0, 9.0),
                    $item('Mandarina', '1 pieza (90 g)', 'Frutas', 45, 0.7, 11.0, 0.2),
                ],
                [
                    $item('Licuado de papaya con leche descremada', '1 vaso (250 ml)', 'Frutas', 110, 8.0, 18.0, 2.0),
                ],
                [
                    $item('Galletas de arroz integral', '2 piezas', 'Cereales y tubérculos', 70, 2.0, 15.0, 0.5),
                    $item('Queso cottage', '3 cucharadas (60 g)', 'Lácteos', 60, 8.0, 2.0, 2.0),
                ],
            ],
            'lunch' => [
                [
                    $item('Pechuga de pollo a la plancha', '150 g', 'Proteínas animales', 250, 46.0, 0.0, 6.0),
                    $item('Arroz integral cocido', '1 taza (160 g)', 'Cereales y tubérculos', 200, 5.0, 42.0, 2.0),
                    $item('Ensalada de lechuga, tomate y pepino', '1 taza', 'Verduras', 30, 1.0, 6.0, 0.3),
                    $item('Aceite de oliva', '1 cucharadita (5 ml)', 'Grasas saludables', 45, 0.0, 0.0, 5.0),
                ],
                [
                    $item('Salmón al horno con limón', '140 g', 'Proteínas animales', 280, 39.0, 0.0, 14.0),
                    $item('Quinoa cocida', '3/4 taza (140 g)', 'Cereales y tubérculos', 165, 6.0, 30.0, 3.0),
                    $item('Brócoli al vapor', '1 taza', 'Verduras', 55, 4.0, 10.0, 1.0),
                ],
                [
                    $item('Tacos de carne asada', '2 piezas (120 g carne + 2 tortillas)', 'Proteínas animales', 320, 28.0, 26.0, 13.0),
                    $item('Frijoles charros escurridos', '1/2 taza', 'Leguminosas', 110, 8.0, 18.0, 1.0),
                    $item('Pico de gallo', '3 cucharadas', 'Verduras', 15, 0.5, 3.0, 0.1),
                ],
                [
                    $item('Atún en agua', '1 lata (120 g escurrido)', 'Proteínas animales', 140, 30.0, 0.0, 1.5),
                    $item('Garbanzos cocidos', '1/2 taza', 'Leguminosas', 135, 7.0, 22.0, 2.5),
                    $item('Espinaca fresca', '1 taza', 'Verduras', 10, 1.0, 2.0, 0.2),
                    $item('Aguacate', '1/3 pieza (50 g)', 'Grasas saludables', 80, 1.0, 4.0, 7.0),
                    $item('Tortillas de maíz', '2 piezas', 'Cereales y tubérculos', 140, 4.0, 30.0, 2.0),
                ],
                [
                    $item('Bistec de res magro a la plancha', '130 g', 'Proteínas animales', 250, 36.0, 0.0, 11.0),
                    $item('Papa asada', '1 pieza mediana (180 g)', 'Cereales y tubérculos', 160, 4.0, 37.0, 0.3),
                    $item('Nopales asados', '1 taza', 'Verduras', 40, 3.0, 8.0, 0.4),
                ],
                [
                    $item('Pasta integral con pollo y verduras', '1 1/2 taza', 'Cereales y tubérculos', 380, 30.0, 48.0, 9.0),
                    $item('Ensalada verde', '1 taza', 'Verduras', 20, 1.0, 4.0, 0.2),
                    $item('Queso parmesano rallado', '1 cucharada (8 g)', 'Lácteos', 25, 2.0, 0.5, 1.8),
                ],
            ],
            'afternoon_snack' => [
                [
                    $item('Bastones de zanahoria', '1 taza', 'Verduras', 50, 1.0, 12.0, 0.3),
                    $item('Aderezo de yogur griego con hierbas', '3 cucharadas (45 g)', 'Lácteos', 45, 5.0, 3.0, 1.0),
                ],
                [
                    $item('Tostada integral con aguacate', '1 pieza', 'Cereales y tubérculos', 160, 4.0, 20.0, 8.0),
                    $item('Jitomate en rodajas', '1/2 pieza', 'Verduras', 15, 0.7, 3.0, 0.2),
                ],
                [
                    $item('Batido de chocolate con leche descremada', '1 vaso (250 ml)', 'Lácteos', 160, 18.0, 20.0, 2.0),
                ],
                [
                    $item('Manzana verde', '1 pieza (150 g)', 'Frutas', 70, 0.4, 19.0, 0.3),
                    $item('Nueces', '6 mitades (12 g)', 'Grasas saludables', 80, 1.8, 1.7, 7.8),
                ],
                [
                    $item('Yogur natural con chía', '1 vaso (200 g)', 'Lácteos', 130, 10.0, 10.0, 5.0),
                ],
                [
                    $item('Pepino con limón y chile en polvo', '1 taza', 'Verduras', 30, 1.0, 7.0, 0.2),
                    $item('Palomitas naturales', '2 tazas', 'Cereales y tubérculos', 60, 2.0, 12.0, 1.0),
                ],
            ],
            'dinner' => [
                [
                    $item('Pescado blanco al vapor', '150 g', 'Proteínas animales', 190, 34.0, 0.0, 5.0),
                    $item('Calabacitas salteadas', '1 taza', 'Verduras', 70, 2.0, 10.0, 3.0),
                    $item('Tortilla de maíz', '1 pieza', 'Cereales y tubérculos', 70, 2.0, 15.0, 1.0),
                ],
                [
                    $item('Ensalada César con pollo a la plancha', '1 plato (150 g pollo + 2 tazas de lechuga)', 'Proteínas animales', 300, 40.0, 10.0, 11.0),
                    $item('Crutones integrales', '2 cucharadas (15 g)', 'Cereales y tubérculos', 50, 2.0, 8.0, 1.0),
                ],
                [
                    $item('Omelette de claras con champiñones', '4 claras + 1 taza de champiñones', 'Proteínas animales', 130, 20.0, 4.0, 3.0),
                    $item('Ensalada mixta', '1 taza', 'Verduras', 25, 1.0, 5.0, 0.2),
                    $item('Pan integral', '1 rebanada (30 g)', 'Cereales y tubérculos', 80, 3.0, 14.0, 1.0),
                ],
                [
                    $item('Sopa de lentejas casera', '1 1/2 taza', 'Leguminosas', 240, 14.0, 38.0, 3.0),
                    $item('Queso panela asado', '60 g', 'Lácteos', 120, 12.0, 3.0, 7.0),
                    $item('Tortilla de maíz', '1 pieza', 'Cereales y tubérculos', 70, 2.0, 15.0, 1.0),
                ],
                [
                    $item('Tacos de pescado al horno', '2 piezas (120 g pescado + 2 tortillas)', 'Proteínas animales', 280, 32.0, 30.0, 5.0),
                    $item('Repollo y zanahoria rallados', '1 taza', 'Verduras', 35, 1.0, 8.0, 0.2),
                ],
                [
                    $item('Revuelto de huevo con ejotes', '2 huevos + 1 taza de ejotes', 'Proteínas animales', 200, 16.0, 8.0, 12.0),
                    $item('Arroz integral', '1/2 taza', 'Cereales y tubérculos', 110, 3.0, 22.0, 1.0),
                ],
            ],
        ];
    }
}
