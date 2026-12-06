<?php

namespace App\Form;

use App\Entity\CineUniverse;
use App\Entity\Movie;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CineUniverseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('name', TextType::class)
            ->add('description', TextareaType::class, ['empty_data' => ''])
            ->add('movies', EntityType::class, ['class' => Movie::class, 'choice_label' => 'title', 'multiple' => true, 'expanded' => false, 'required' => false]);
    }
    public function configureOptions(OptionsResolver $resolver): void { $resolver->setDefaults(['data_class' => CineUniverse::class, 'csrf_protection' => true]); }
}
