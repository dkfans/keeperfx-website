<?php

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\ManyToOneAssociationMapping;

class CollectionCacheEvictListener
{
    /** @var array<string, array{class-string, string, mixed}> */
    private array $pending_evictions = [];

    public function onFlush(OnFlushEventArgs $args): void
    {
        $this->pending_evictions = [];

        $em = $args->getObjectManager();
        if (!$em instanceof EntityManagerInterface || $em->getCache() === null) {
            return;
        }

        $uow = $em->getUnitOfWork();

        foreach ($uow->getScheduledEntityInsertions() as $entity) {
            $this->collectEntityAssociations($em, $entity);
        }

        foreach ($uow->getScheduledEntityDeletions() as $entity) {
            $this->collectEntityAssociations($em, $entity);
        }

        foreach ($uow->getScheduledEntityUpdates() as $entity) {
            $meta       = $em->getClassMetadata($entity::class);
            $change_set = $uow->getEntityChangeSet($entity);

            foreach ($meta->associationMappings as $mapping) {
                if (!$mapping instanceof ManyToOneAssociationMapping || $mapping->inversedBy === null) {
                    continue;
                }

                if (!isset($change_set[$mapping->fieldName])) {
                    continue;
                }

                [$old_target, $new_target] = $change_set[$mapping->fieldName];

                if ($old_target !== null) {
                    $this->queueEviction($em, $mapping, $old_target);
                }

                if ($new_target !== null) {
                    $this->queueEviction($em, $mapping, $new_target);
                }
            }
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if (empty($this->pending_evictions)) {
            return;
        }

        $em = $args->getObjectManager();
        if (!$em instanceof EntityManagerInterface) {
            $this->pending_evictions = [];

            return;
        }

        $cache = $em->getCache();
        if ($cache !== null) {
            foreach ($this->pending_evictions as [$class_name, $association, $owner_id]) {
                $cache->evictCollection($class_name, $association, $owner_id);
            }
        }

        $this->pending_evictions = [];
    }

    private function collectEntityAssociations(EntityManagerInterface $em, object $entity): void
    {
        $meta = $em->getClassMetadata($entity::class);

        foreach ($meta->associationMappings as $mapping) {
            if (!$mapping instanceof ManyToOneAssociationMapping || $mapping->inversedBy === null) {
                continue;
            }

            $target_entity = $meta->getFieldValue($entity, $mapping->fieldName);
            if ($target_entity !== null) {
                $this->queueEviction($em, $mapping, $target_entity);
            }
        }
    }

    private function queueEviction(
        EntityManagerInterface $em,
        ManyToOneAssociationMapping $mapping,
        object $target_entity,
    ): void {
        \assert($mapping->inversedBy !== null);

        /** @var ClassMetadata<object> $target_meta */
        $target_meta = $em->getClassMetadata($mapping->targetEntity);

        if (!$target_meta->hasAssociation($mapping->inversedBy)) {
            return;
        }

        // Skip collections that do not have #[ORM\Cache] enabled
        $inverse_mapping = $target_meta->getAssociationMapping($mapping->inversedBy);
        if ($inverse_mapping->cache === null) {
            return;
        }

        // Reads identifier without initializing lazy objects / proxies
        $id_values = $target_meta->getIdentifierValues($target_entity);
        if (empty($id_values)) {
            return;
        }

        $owner_id = \count($id_values) === 1 ? \reset($id_values) : $id_values;
        $key      = $target_meta->rootEntityName . '::' . $mapping->inversedBy . '::' . \serialize($owner_id);

        $this->pending_evictions[$key] = [
            $target_meta->rootEntityName,
            $mapping->inversedBy,
            $owner_id,
        ];
    }
}
