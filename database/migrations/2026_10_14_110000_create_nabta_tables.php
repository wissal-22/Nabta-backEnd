<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Parcels table (Parcelles agricoles)
        Schema::create('parcels', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. "Parcelle Ain Diab - Oliviers"
            $table->string('douar')->default('Ben Guerir'); // Douar / Commune in Rhamna
            $table->string('crop_type'); // Olivier, Céréales / Blé, Maraîchage, Grenadier, Cumin
            $table->decimal('area_ha', 8, 2); // Surface in hectares
            $table->string('soil_type'); // Argilo-limoneux, Sablo-limoneux, Calcaire-caillouteux
            $table->string('irrigation_system'); // Goutte-à-goutte, Aspersion, Gravitaire
            $table->date('planting_date')->nullable();
            $table->boolean('has_sensor')->default(false);
            $table->string('sensor_id')->nullable();
            $table->decimal('moisture_20cm', 5, 2)->default(35.0); // % moisture at 20cm
            $table->decimal('moisture_40cm', 5, 2)->default(42.0); // % moisture at 40cm
            $table->decimal('soil_temp', 5, 2)->default(24.5); // °C
            $table->decimal('ndvi_index', 4, 2)->default(0.72); // Satellite NDVI 0.0 - 1.0
            $table->string('health_status')->default('Bonne'); // Excellente, Bonne, Stress Modéré, Stress Hydrique Sévère
            $table->decimal('target_water_daily_m3', 8, 2)->default(18.5); // Target daily water
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 2. Irrigation Logs (Historique et recommandations d'irrigation)
        Schema::create('irrigation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcel_id')->constrained('parcels')->onDelete('cascade');
            $table->date('date');
            $table->boolean('recommended_irrigate')->default(true);
            $table->integer('recommended_duration_min')->default(60);
            $table->decimal('recommended_volume_m3', 8, 2)->default(22.0);
            $table->integer('actual_duration_min')->default(0);
            $table->decimal('actual_volume_m3', 8, 2)->default(0.0);
            $table->decimal('water_saved_m3', 8, 2)->default(0.0);
            $table->decimal('savings_percent', 5, 2)->default(0.0);
            $table->string('status')->default('scheduled'); // scheduled, completed, skipped
            $table->text('recommendation_reason')->nullable();
            $table->timestamps();
        });

        // 3. Weather Alerts (Alertes agrométéorologiques régionales Rhamna)
        Schema::create('weather_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('title_ar')->nullable();
            $table->string('alert_type'); // canicule_chergui, gel, vent_fort, secheresse, orage
            $table->string('severity')->default('warning'); // info, warning, danger
            $table->text('description');
            $table->text('description_ar')->nullable();
            $table->text('recommended_action');
            $table->text('recommended_action_ar')->nullable();
            $table->string('province')->default('Rhamna');
            $table->timestamp('valid_until')->nullable();
            $table->boolean('sms_sent')->default(false);
            $table->boolean('whatsapp_sent')->default(false);
            $table->timestamps();
        });

        // 4. Crop Logs (Carnet de culture)
        Schema::create('crop_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcel_id')->constrained('parcels')->onDelete('cascade');
            $table->date('date');
            $table->string('operation_type'); // semis, irrigation, fertilisation, traitement, taille, desherbage, recolte
            $table->string('title');
            $table->string('product_used')->nullable(); // Engrais 14-28-14, Bouillie bordelaise, etc.
            $table->string('dosage')->nullable();
            $table->text('observations')->nullable();
            $table->boolean('technician_verified')->default(false);
            $table->timestamps();
        });

        // 5. Disease Diagnostics (Diagnostic IA des maladies et ravageurs)
        Schema::create('disease_diagnostics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcel_id')->nullable()->constrained('parcels')->onDelete('set null');
            $table->string('crop_name');
            $table->string('disease_name');
            $table->string('disease_name_ar')->nullable();
            $table->string('pathogen')->nullable();
            $table->decimal('confidence', 5, 2)->default(94.5); // e.g. 96.2%
            $table->string('severity')->default('Moyen'); // Faible, Moyen, Élevé, Critique
            $table->text('symptoms');
            $table->text('symptoms_ar')->nullable();
            $table->text('bio_treatment');
            $table->text('bio_treatment_ar')->nullable();
            $table->text('conventional_treatment');
            $table->text('conventional_treatment_ar')->nullable();
            $table->string('image_url')->nullable();
            $table->timestamps();
        });

        // 6. Agricultural Advices (Conseils agricoles régionaux ONCA / INRA)
        Schema::create('agricultural_advices', function (Blueprint $table) {
            $table->id();
            $table->string('season'); // Automne, Hiver, Printemps, Été
            $table->string('category'); // irrigation, fertilisation, phytosanitaire, sol
            $table->string('title_fr');
            $table->string('title_ar');
            $table->text('content_fr');
            $table->text('content_ar');
            $table->text('content_darija')->nullable();
            $table->string('source')->default('ONCA / UM6P Rhamna');
            $table->integer('priority')->default(1);
            $table->timestamps();
        });

        // 7. Technician Messages (Messagerie et accompagnement)
        Schema::create('technician_messages', function (Blueprint $table) {
            $table->id();
            $table->string('farmer_name');
            $table->string('farmer_phone')->nullable();
            $table->string('douar')->nullable();
            $table->text('message');
            $table->text('reply')->nullable();
            $table->string('technician_name')->nullable();
            $table->string('status')->default('pending'); // pending, answered
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('technician_messages');
        Schema::dropIfExists('agricultural_advices');
        Schema::dropIfExists('disease_diagnostics');
        Schema::dropIfExists('crop_logs');
        Schema::dropIfExists('weather_alerts');
        Schema::dropIfExists('irrigation_logs');
        Schema::dropIfExists('parcels');
    }
};
