<?php

declare(strict_types=1);

namespace App\Infrastructure\Availability;

use App\Application\Booking\Port\AvailabilityGatewayInterface;
use App\Domain\Booking\Entity\BookingPeriod;
use App\Domain\Shared\ValueObject\HotelId;
use Redis;
use RedisArray;
use RedisCluster;

/**
 * Redis-backed availability reservation gateway.
 *
 * Keys follow pattern: availability:{hotelId}:{roomId}:{date}.
 * Value is the number of bookings for that date (incremented).
 *
 * Uses Redis Pipeline for performance optimization:
 * - Sends all commands at once (batch), without waiting for response on each
 * - Reduces round-trip time (RTT) from N to 1
 * - NOT atomic: if one command fails, others will still execute
 *
 * Why Pipeline, not Transaction (MULTI/EXEC)?
 * - Commands are independent (each day is reserved separately)
 * - If one day fails, others should still be reserved
 * - Pipeline is faster than Transaction
 *
 * Why not Lua Script?
 * - Logic is simple (only INCR)
 * - Pipeline is sufficient for our use case
 * - If limit checking or "all or nothing" atomicity is needed → use Lua Script
 *
 * Pipeline configuration:
 * - Line 61: $this->redis->multi(Redis::PIPELINE) - this is where Pipeline is configured
 * - Redis::PIPELINE constant = batch mode (non-atomic, fast)
 * - Redis::MULTI constant = transaction mode (atomic, slower)
 */
final class RedisAvailabilityGateway implements AvailabilityGatewayInterface
{
    public function __construct(private Redis|RedisCluster|RedisArray $redis)
    {
    }

    /**
     * Reserves availability for booking periods.
     *
     * Uses Pipeline for fast batch sending of commands.
     * Each day of the period is reserved separately via INCR.
     *
     * Example: if booking is for 7 days → 7 INCR commands are sent at once.
     *
     * ⚠️ IMPORTANT: Pipeline is NOT atomic!
     * - If Redis crashes during execution → partial reservation is possible
     * - If one day fails (e.g., key doesn't exist) → other days will still be reserved
     * - For critical operations (where "all or nothing" guarantee is needed) → use Transaction or Lua Script
     *
     * @param BookingPeriod[] $periods
     */
    public function reserve(HotelId $hotelId, array $periods): void
    {
        // Create pipeline: commands will be sent in batch
        // Redis::PIPELINE = non-atomic, but fast (THIS IS WHERE PIPELINE IS CONFIGURED)
        // Redis::MULTI = atomic (Transaction), but slower
        // 
        // The multi() method accepts a mode parameter:
        // - Redis::PIPELINE: batch mode (commands sent together, not atomic)
        // - Redis::MULTI: transaction mode (commands executed atomically)
        $pipeline = $this->redis->multi(Redis::PIPELINE);

        foreach ($periods as $period) {
            if (!$period instanceof BookingPeriod) {
                continue;
            }

            // For each day of the period, create a separate INCR command
            foreach ($period->stay()->iterateDays() as $day) {
                $key = $this->buildKey($hotelId->value(), $period->roomId()->value(), $day->format('Y-m-d'));
                
                // Add command to pipeline (it is NOT executed immediately!)
                // All commands are stored in client buffer
                $pipeline->incr($key);
            }
        }

        // Only now all commands are sent to Redis server at once
        // Redis executes them sequentially, but client doesn't wait for response on each
        // Results come after all commands are executed
        $pipeline->exec();
        
        // Note: if result processing is needed:
        // $results = $pipeline->exec();
        // foreach ($results as $index => $result) {
        //     // $result = new value after INCR
        // }
    }

    private function buildKey(string $hotelId, string $roomId, string $day): string
    {
        return sprintf('availability:%s:%s:%s', $hotelId, $roomId, $day);
    }
}

