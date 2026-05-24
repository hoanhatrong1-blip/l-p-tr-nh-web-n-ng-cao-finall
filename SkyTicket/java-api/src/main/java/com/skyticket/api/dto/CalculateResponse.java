package com.skyticket.api.dto;

public class CalculateResponse {
    private double baseAmount;
    private double taxAmount;
    private double serviceFee;
    private double discountAmount;
    private double totalAmount;

    public CalculateResponse(double baseAmount, double taxAmount, double serviceFee, double discountAmount, double totalAmount) {
        this.baseAmount = baseAmount;
        this.taxAmount = taxAmount;
        this.serviceFee = serviceFee;
        this.discountAmount = discountAmount;
        this.totalAmount = totalAmount;
    }

    public double getBaseAmount() {
        return baseAmount;
    }

    public double getTaxAmount() {
        return taxAmount;
    }

    public double getServiceFee() {
        return serviceFee;
    }

    public double getDiscountAmount() {
        return discountAmount;
    }

    public double getTotalAmount() {
        return totalAmount;
    }
}
