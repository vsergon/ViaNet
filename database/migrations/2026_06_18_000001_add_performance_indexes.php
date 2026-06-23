<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // WiFi Sessions - optimize for analytics and session queries
        Schema::table('wifi_sessions', function (Blueprint $table) {
            $table->index(['organization_id', 'session_start']);
            $table->index(['organization_id', 'session_end']);
            $table->index(['organization_id', 'device_mac']);
            $table->index(['member_id', 'session_start']);
            $table->index(['session_start', 'session_end']);
        });

        // Ad Impressions - optimize for analytics queries
        Schema::table('ad_impressions', function (Blueprint $table) {
            $table->index(['organization_id', 'viewed_at']);
            $table->index(['advertisement_id', 'viewed_at']);
            $table->index(['wifi_session_id', 'viewed_at']);
            $table->index(['organization_id', 'advertisement_id', 'viewed_at']);
        });

        // Ad Clicks - optimize for analytics queries
        Schema::table('ad_clicks', function (Blueprint $table) {
            $table->index(['organization_id', 'clicked_at']);
            $table->index(['advertisement_id', 'clicked_at']);
            $table->index(['wifi_session_id', 'clicked_at']);
            $table->index(['organization_id', 'advertisement_id', 'clicked_at']);
        });

        // Payments - optimize for payment queries and analytics
        Schema::table('payments', function (Blueprint $table) {
            $table->index(['organization_id', 'status', 'created_at']);
            $table->index(['organization_id', 'paid_at']);
            $table->index(['phone_number', 'created_at']);
            $table->index(['member_id', 'created_at']);
            $table->index(['voucher_id', 'created_at']);
        });

        // Payment Transactions - optimize for transaction lookups
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->index(['payment_id', 'transaction_type', 'created_at']);
            $table->index(['checkout_request_id', 'transaction_type']);
            $table->index(['merchant_request_id', 'transaction_type']);
            $table->index(['created_at', 'transaction_type']);
        });

        // Members - optimize for member lookups
        Schema::table('members', function (Blueprint $table) {
            $table->index(['organization_id', 'phone_number']);
            $table->index(['organization_id', 'email']);
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'created_at']);
        });

        // Vouchers - optimize for voucher queries
        Schema::table('vouchers', function (Blueprint $table) {
            $table->index(['organization_id', 'code']);
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'status', 'created_at']);
            $table->index(['organization_id', 'expires_at']);
            $table->index(['code', 'status']);
        });

        // Advertisements - optimize for ad queries
        Schema::table('advertisements', function (Blueprint $table) {
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'start_date', 'end_date']);
            $table->index(['organization_id', 'created_at']);
        });

        // Campaigns - optimize for campaign queries
        Schema::table('campaigns', function (Blueprint $table) {
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'start_date', 'end_date']);
            $table->index(['organization_id', 'created_at']);
        });

        // Audit Logs - optimize for audit trail queries
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index(['organization_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['organization_id', 'action', 'created_at']);
        });

        // Portal Activity Logs - optimize for activity analytics
        Schema::table('portal_activity_logs', function (Blueprint $table) {
            $table->index(['organization_id', 'created_at']);
            $table->index(['wifi_session_id', 'created_at']);
            $table->index(['organization_id', 'activity_type', 'created_at']);
        });

        // Terms Acceptances - optimize for compliance queries
        Schema::table('terms_acceptances', function (Blueprint $table) {
            $table->index(['organization_id', 'created_at']);
            $table->index(['member_id', 'created_at']);
            $table->index(['organization_id', 'terms_version', 'created_at']);
        });

        // Access Profiles - optimize for profile lookups
        Schema::table('access_profiles', function (Blueprint $table) {
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'created_at']);
        });

        // Routers - optimize for router queries
        Schema::table('routers', function (Blueprint $table) {
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'created_at']);
            $table->index(['ip_address']);
        });
    }

    public function down(): void
    {
        // WiFi Sessions
        Schema::table('wifi_sessions', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'session_start']);
            $table->dropIndex(['organization_id', 'session_end']);
            $table->dropIndex(['organization_id', 'device_mac']);
            $table->dropIndex(['member_id', 'session_start']);
            $table->dropIndex(['session_start', 'session_end']);
        });

        // Ad Impressions
        Schema::table('ad_impressions', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'viewed_at']);
            $table->dropIndex(['advertisement_id', 'viewed_at']);
            $table->dropIndex(['wifi_session_id', 'viewed_at']);
            $table->dropIndex(['organization_id', 'advertisement_id', 'viewed_at']);
        });

        // Ad Clicks
        Schema::table('ad_clicks', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'clicked_at']);
            $table->dropIndex(['advertisement_id', 'clicked_at']);
            $table->dropIndex(['wifi_session_id', 'clicked_at']);
            $table->dropIndex(['organization_id', 'advertisement_id', 'clicked_at']);
        });

        // Payments
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'status', 'created_at']);
            $table->dropIndex(['organization_id', 'paid_at']);
            $table->dropIndex(['phone_number', 'created_at']);
            $table->dropIndex(['member_id', 'created_at']);
            $table->dropIndex(['voucher_id', 'created_at']);
        });

        // Payment Transactions
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropIndex(['payment_id', 'transaction_type', 'created_at']);
            $table->dropIndex(['checkout_request_id', 'transaction_type']);
            $table->dropIndex(['merchant_request_id', 'transaction_type']);
            $table->dropIndex(['created_at', 'transaction_type']);
        });

        // Members
        Schema::table('members', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'phone_number']);
            $table->dropIndex(['organization_id', 'email']);
            $table->dropIndex(['organization_id', 'status']);
            $table->dropIndex(['organization_id', 'created_at']);
        });

        // Vouchers
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'code']);
            $table->dropIndex(['organization_id', 'status']);
            $table->dropIndex(['organization_id', 'status', 'created_at']);
            $table->dropIndex(['organization_id', 'expires_at']);
            $table->dropIndex(['code', 'status']);
        });

        // Advertisements
        Schema::table('advertisements', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'status']);
            $table->dropIndex(['organization_id', 'start_date', 'end_date']);
            $table->dropIndex(['organization_id', 'created_at']);
        });

        // Campaigns
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'status']);
            $table->dropIndex(['organization_id', 'start_date', 'end_date']);
            $table->dropIndex(['organization_id', 'created_at']);
        });

        // Audit Logs
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'created_at']);
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['organization_id', 'action', 'created_at']);
        });

        // Portal Activity Logs
        Schema::table('portal_activity_logs', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'created_at']);
            $table->dropIndex(['wifi_session_id', 'created_at']);
            $table->dropIndex(['organization_id', 'activity_type', 'created_at']);
        });

        // Terms Acceptances
        Schema::table('terms_acceptances', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'created_at']);
            $table->dropIndex(['member_id', 'created_at']);
            $table->dropIndex(['organization_id', 'terms_version', 'created_at']);
        });

        // Access Profiles
        Schema::table('access_profiles', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'status']);
            $table->dropIndex(['organization_id', 'created_at']);
        });

        // Routers
        Schema::table('routers', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'status']);
            $table->dropIndex(['organization_id', 'created_at']);
            $table->dropIndex(['ip_address']);
        });
    }
};
