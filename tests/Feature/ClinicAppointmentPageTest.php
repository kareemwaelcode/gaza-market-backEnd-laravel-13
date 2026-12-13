<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ClinicAppointmentPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_place_page_contains_the_appointment_modal_and_its_hidden_open_button(): void
    {
        $html = $this->get('/gazamarket/menu')->assertOk()->getContent();

        foreach (['appointmentModal', 'appointmentForm', 'appointmentDone', 'placeAppointmentBtn', 'placeAppointmentNote', 'apptName', 'apptCode', 'apptPhone', 'apptDate', 'apptTime', 'apptReason', 'apptNote', 'apptSubmit'] as $id) {
            $this->assertSame(1, substr_count($html, 'id="'.$id.'"'), "id {$id} must appear exactly once");
        }

        $this->assertMatchesRegularExpression('/id="placeAppointmentBtn"[^>]*\shidden/', $html);
        $this->assertStringContainsString('gazaMarket/js/appointment-booking.js', $html);
        $this->assertLessThan(
            strpos($html, 'gazaMarket/js/menu.js'),
            strpos($html, 'gazaMarket/js/appointment-booking.js')
        );
    }

    public function test_booking_modal_for_tables_is_untouched(): void
    {
        $html = $this->get('/gazamarket/menu')->assertOk()->getContent();

        foreach (['bookingModal', 'bookingForm', 'placeBookBtn', 'bookTable'] as $id) {
            $this->assertSame(1, substr_count($html, 'id="'.$id.'"'), "id {$id} must appear exactly once");
        }
    }

    public function test_client_posts_to_the_existing_appointments_endpoint_with_the_expected_fields(): void
    {
        $js = File::get(public_path('gazaMarket/js/places-api.js'));

        $this->assertStringContainsString("'/appointments'", $js);
        $this->assertStringContainsString('async function createAppointment(', $js);
        $this->assertStringContainsString('function validateAppointment(', $js);

        foreach (['countryCode: code', 'whatsapp: digits', 'datetime: new Date(instant).toISOString()'] as $field) {
            $this->assertStringContainsString($field, $js);
        }

        $this->assertMatchesRegularExpression('/^createAppointment,\r?$/m', $js);
        $this->assertMatchesRegularExpression('/^validateAppointment,\r?$/m', $js);
    }

    public function test_menu_script_hands_clinic_hours_to_the_appointment_script(): void
    {
        $js = File::get(public_path('gazaMarket/js/menu.js'));

        $this->assertStringContainsString('window.GMAppointment.setPlace(slug, hours)', $js);
    }

    public function test_appointment_script_handles_the_server_error_codes(): void
    {
        $js = File::get(public_path('gazaMarket/js/appointment-booking.js'));

        foreach (["'plan_limit_reached'", "'conflict'", "'validation'", "'rate_limited'", 'window.GMAppointment'] as $needle) {
            $this->assertStringContainsString($needle, $js);
        }
    }

    public function test_every_appointment_translation_key_exists_in_both_languages(): void
    {
        $js = File::get(public_path('gazaMarket/js/translations.js'));

        $keys = ['appt.open', 'appt.title', 'appt.sub', 'appt.reason', 'appt.reasonPh', 'appt.notePh', 'appt.submit', 'appt.noSlots', 'appt.dayClosed', 'appt.errTaken', 'appt.unavailable', 'appt.doneTitle', 'appt.doneDesc'];

        foreach ($keys as $key) {
            $this->assertSame(2, preg_match_all('/"'.preg_quote($key, '/').'":/', $js), "{$key} must exist once per language");
        }
    }

    public function test_service_worker_precaches_the_appointment_script(): void
    {
        $sw = File::get(public_path('gazaMarket/sw.js'));

        $this->assertStringContainsString("'js/appointment-booking.js'", $sw);
        $this->assertFileExists(public_path('gazaMarket/js/appointment-booking.js'));
    }
}