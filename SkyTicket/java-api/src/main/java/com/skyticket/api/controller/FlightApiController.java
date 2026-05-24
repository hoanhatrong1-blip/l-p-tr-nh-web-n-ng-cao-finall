package com.skyticket.api.controller;

import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.web.bind.annotation.*;

import java.util.ArrayList;
import java.util.List;
import java.util.Map;

@RestController
@RequestMapping("/api/flights")
@CrossOrigin(origins = "*")
public class FlightApiController {
    private final JdbcTemplate jdbcTemplate;

    public FlightApiController(JdbcTemplate jdbcTemplate) {
        this.jdbcTemplate = jdbcTemplate;
    }

    @GetMapping("/search")
    public List<Map<String, Object>> search(
            @RequestParam(required = false) String departure,
            @RequestParam(required = false) String arrival,
            @RequestParam(required = false) String date,
            @RequestParam(defaultValue = "1") Integer passengers,
            @RequestParam(defaultValue = "economy") String ticketClass
    ) {
        String priceColumn = "business".equalsIgnoreCase(ticketClass) ? "f.business_price" : "f.economy_price";
        StringBuilder sql = new StringBuilder("""
                SELECT f.id AS flightId, f.flight_code AS flightCode, al.airline_name AS airlineName,
                       dep.airport_code AS departureAirport, arr.airport_code AS arrivalAirport,
                       f.departure_time AS departureTime, f.arrival_time AS arrivalTime,
                       %s AS price, f.available_seats AS availableSeats
                FROM flights f
                JOIN airlines al ON al.id = f.airline_id
                JOIN airports dep ON dep.id = f.departure_airport_id
                JOIN airports arr ON arr.id = f.arrival_airport_id
                WHERE f.status IN ('scheduled','delayed') AND f.departure_time > NOW() AND f.available_seats >= ?
                """.formatted(priceColumn));
        List<Object> params = new ArrayList<>();
        params.add(passengers == null ? 1 : passengers);

        if (departure != null && !departure.isBlank()) {
            sql.append(" AND dep.airport_code = ?");
            params.add(departure.toUpperCase());
        }
        if (arrival != null && !arrival.isBlank()) {
            sql.append(" AND arr.airport_code = ?");
            params.add(arrival.toUpperCase());
        }
        if (date != null && !date.isBlank()) {
            sql.append(" AND DATE(f.departure_time) = ?");
            params.add(date);
        }
        sql.append(" ORDER BY price ASC");

        return jdbcTemplate.queryForList(sql.toString(), params.toArray());
    }

    @GetMapping("/{id}")
    public Map<String, Object> detail(@PathVariable Integer id) {
        return jdbcTemplate.queryForMap("""
                SELECT f.*, al.airline_name, dep.airport_code AS dep_code, dep.city AS dep_city,
                       arr.airport_code AS arr_code, arr.city AS arr_city
                FROM flights f
                JOIN airlines al ON al.id = f.airline_id
                JOIN airports dep ON dep.id = f.departure_airport_id
                JOIN airports arr ON arr.id = f.arrival_airport_id
                WHERE f.id = ?
                """, id);
    }
}
